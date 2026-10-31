<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Invoices\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Support\TerbilangHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

final class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $company = Auth::user()->currentCompany();
        $status = $request->query('status');
        $search = $request->query('search');

        $query = Invoice::query()
            ->with(['client', 'payments'])
            ->latest();

        if ($company) {
            $query->where('company_id', $company->id);
        }

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhere('po_number', 'like', "%{$search}%")
                  ->orWhereHas('client', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        $invoices = $query->paginate(15)->withQueryString();

        return view('invoices.index', [
            'invoices' => $invoices,
            'currentStatus' => $status ?? 'all',
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        $company = Auth::user()->currentCompany();

        $clients = Client::query()
            ->when($company, fn ($q) => $q->where('company_id', $company->id)->orWhereNull('company_id'))
            ->orderBy('name')
            ->get();

        $products = Product::query()
            ->when($company, fn ($q) => $q->where('company_id', $company->id)->orWhereNull('company_id'))
            ->orderBy('name')
            ->get();

        return view('invoices.create', [
            'company' => $company,
            'clients' => $clients,
            'products' => $products,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $company = Auth::user()->currentCompany();

        // Validasi Payload & Cegah IDOR Tenant Crossing
        $validated = $request->validate([
            'client_id' => [
                'required',
                Rule::exists('clients', 'id')->where(function ($query) use ($company) {
                    if ($company) {
                        $query->where(function ($q) use ($company) {
                            $q->where('company_id', $company->id)->orWhereNull('company_id');
                        });
                    }
                }),
            ],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'po_number' => ['nullable', 'string', 'max:100'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'terms' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.unit' => ['nullable', 'string', 'max:50'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:100000000000'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.product_id' => [
                'nullable',
                Rule::exists('products', 'id')->where(function ($query) use ($company) {
                    if ($company) {
                        $query->where(function ($q) use ($company) {
                            $q->where('company_id', $company->id)->orWhereNull('company_id');
                        });
                    }
                }),
            ],
        ]);

        $invoice = DB::transaction(function () use ($validated, $company) {
            $subtotalCents = 0;
            $itemsData = [];

            foreach ($validated['items'] as $item) {
                $qty = (int) $item['quantity'];
                $priceRupiah = (float) $item['unit_price'];
                $unitPriceCents = (int) round($priceRupiah * 100);

                $discPercent = isset($item['discount_percent']) ? (float) $item['discount_percent'] : 0.0;
                $grossItemTotal = $qty * $unitPriceCents;
                $discAmount = (int) round($grossItemTotal * ($discPercent / 100));
                $netItemTotal = $grossItemTotal - $discAmount;

                $subtotalCents += $netItemTotal;

                $itemsData[] = [
                    'product_id' => $item['product_id'] ?? null,
                    'description' => $item['description'],
                    'quantity' => $qty,
                    'unit' => $item['unit'] ?: 'Unit',
                    'unit_price' => $unitPriceCents,
                    'discount_percent' => $discPercent,
                    'subtotal' => $netItemTotal,
                ];
            }

            $taxRate = (float) $validated['tax_rate'];
            $taxAmountCents = (int) round($subtotalCents * ($taxRate / 100));
            $totalAmountCents = $subtotalCents + $taxAmountCents;

            $invoice = Invoice::create([
                'company_id' => $company?->id,
                'client_id' => $validated['client_id'],
                'status' => InvoiceStatus::Draft,
                'issue_date' => $validated['issue_date'],
                'due_date' => $validated['due_date'],
                'po_number' => $validated['po_number'] ?? null,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmountCents,
                'subtotal_amount' => $subtotalCents,
                'total_amount' => $totalAmountCents,
                'currency' => 'IDR',
                'notes' => $validated['notes'] ?? null,
                'terms' => $validated['terms'] ?? null,
            ]);

            foreach ($itemsData as $data) {
                $invoice->items()->create($data);
            }

            return $invoice;
        });

        // Invalidate cache statistik dashboard
        if ($company) {
            Cache::forget("dashboard_stats_{$company->id}");
        }

        return redirect()->route('invoices.show', $invoice)
            ->with('success', 'Draft invoice berhasil dibuat!');
    }

    public function show(Invoice $invoice): View
    {
        // Otorisasi Kepemilikan Tenant (Anti-IDOR)
        Gate::authorize('view', $invoice);

        $invoice->load(['client', 'company', 'items.product', 'payments']);

        $amountInRupiah = $invoice->total_amount ? (int) ($invoice->total_amount->getMinorAmount()->toInt() / 100) : 0;
        $terbilang = TerbilangHelper::make($amountInRupiah);

        $verifyUrl = URL::signedRoute('invoice.public.view', ['invoice' => $invoice->id]);
        $qrSvg = QrCode::size(120)->generate($verifyUrl);

        return view('invoices.show', [
            'invoice' => $invoice,
            'terbilang' => $terbilang,
            'verifyUrl' => $verifyUrl,
            'qrSvg' => $qrSvg,
        ]);
    }

    public function finalize(Invoice $invoice): RedirectResponse
    {
        // Otorisasi Kepemilikan Tenant
        Gate::authorize('finalize', $invoice);

        if (! $invoice->isEditable()) {
            return back()->with('error', 'Invoice sudah dikirim atau bukan draft.');
        }

        $invoice->update([
            'status' => InvoiceStatus::Sent,
            'sent_at' => now(),
        ]);

        if ($invoice->company_id) {
            Cache::forget("dashboard_stats_{$invoice->company_id}");
        }

        return back()->with('success', "Invoice resmi berhasil diterbitkan dengan nomor {$invoice->invoice_number}!");
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        // Otorisasi Kepemilikan Tenant
        Gate::authorize('delete', $invoice);

        if (! $invoice->isEditable()) {
            return back()->with('error', 'Invoice yang sudah aktif tidak boleh dihapus.');
        }

        $companyId = $invoice->company_id;
        $invoice->delete();

        if ($companyId) {
            Cache::forget("dashboard_stats_{$companyId}");
        }

        return redirect()->route('invoices.index')
            ->with('success', 'Invoice berhasil dihapus.');
    }
}
