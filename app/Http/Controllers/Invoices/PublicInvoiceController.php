<?php

declare(strict_types=1);

namespace App\Http\Controllers\Invoices;

use App\Models\Invoice;
use Illuminate\Contracts\View\View;

final class PublicInvoiceController
{
    public function show(Invoice $invoice): View
    {
        // Cek snapshot client, kalau gak ada ambil dari relasi (dengan fallback array kosong jika null)
        $clientData = $invoice->metadata['client_snapshot'] ?? $invoice->client?->toArray() ?? [];

        return view('public.invoice', [
            'invoice' => $invoice->load(['items']),
            'client' => $clientData,
        ]);
    }
}

