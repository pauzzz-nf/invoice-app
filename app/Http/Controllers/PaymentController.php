<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Invoices\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

final class PaymentController extends Controller
{
    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        // Otorisasi Tenant (Hanya pemilik invoice yang berhak mencatat pembayaran)
        Gate::authorize('addPayment', $invoice);

        // Integritas Bisnis: Pembayaran hanya sah pada faktur yang sudah diterbitkan
        if ($invoice->status === InvoiceStatus::Draft) {
            return back()->with('error', 'Pembayaran tidak dapat dicatat pada invoice yang masih berstatus DRAFT. Terbitkan invoice terlebih dahulu.');
        }

        $balanceMinor = $invoice->balance->getMinorAmount()->toInt();
        $balanceRupiah = $balanceMinor / 100;

        if ($balanceMinor <= 0) {
            return back()->with('error', 'Invoice ini sudah lunas sepenuhnya.');
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:' . $balanceRupiah],
            'paid_at' => ['required', 'date'],
            'method' => ['required', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:255'],
        ], [
            'amount.max' => 'Nominal pembayaran tidak boleh melebihi sisa tagihan (Rp ' . number_format($balanceRupiah, 0, ',', '.') . ').',
        ]);

        $amountCents = (int) round(((float) $validated['amount']) * 100);

        Payment::create([
            'invoice_id' => $invoice->id,
            'amount' => $amountCents,
            'paid_at' => $validated['paid_at'],
            'method' => $validated['method'],
            'reference' => $validated['reference'] ?? null,
        ]);

        // Refresh invoice untuk kalkulasi sisa saldo terbaru
        $invoice->refresh();

        if ($invoice->balance->getMinorAmount()->toInt() <= 0 && $invoice->status === InvoiceStatus::Sent) {
            $invoice->update(['status' => InvoiceStatus::Paid]);
        }

        if ($invoice->company_id) {
            Cache::forget("dashboard_stats_{$invoice->company_id}");
        }

        return back()->with('success', 'Pembayaran berhasil diverifikasi dan dicatat!');
    }
}
