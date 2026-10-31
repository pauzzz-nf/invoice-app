<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Invoices\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $company = $user->currentCompany();
        $companyId = $company?->id ?? 0;

        $query = Invoice::query();
        if ($company) {
            $query->where('company_id', $company->id);
        }

        $invoices = (clone $query)->with(['client', 'payments'])->latest()->take(6)->get();

        // Caching statistik agregat per tenant selama 60 detik untuk mencegah database overhead
        $stats = Cache::remember("dashboard_stats_{$companyId}", 60, function () use ($query, $company) {
            $totalInvoicedCents = (int) (clone $query)->where('status', '!=', InvoiceStatus::Void)->sum('total_amount');

            $paidQuery = Payment::query();
            if ($company) {
                $paidQuery->whereHas('invoice', fn ($q) => $q->where('company_id', $company->id));
            }
            $totalPaidCents = (int) $paidQuery->sum('amount');
            $pendingCents = max(0, $totalInvoicedCents - $totalPaidCents);

            $counts = [
                'all' => (clone $query)->count(),
                'draft' => (clone $query)->where('status', InvoiceStatus::Draft)->count(),
                'sent' => (clone $query)->where('status', InvoiceStatus::Sent)->count(),
                'paid' => (clone $query)->where('status', InvoiceStatus::Paid)->count(),
                'overdue' => (clone $query)->where('status', InvoiceStatus::Overdue)->count(),
            ];

            return [
                'totalInvoicedCents' => $totalInvoicedCents,
                'totalPaidCents' => $totalPaidCents,
                'pendingCents' => $pendingCents,
                'counts' => $counts,
            ];
        });

        return view('dashboard', [
            'company' => $company,
            'recentInvoices' => $invoices,
            'totalInvoicedCents' => $stats['totalInvoicedCents'],
            'totalPaidCents' => $stats['totalPaidCents'],
            'pendingCents' => $stats['pendingCents'],
            'counts' => $stats['counts'],
        ]);
    }
}
