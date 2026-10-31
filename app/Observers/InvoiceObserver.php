<?php

declare(strict_types=1);

namespace App\Observers;

use App\Domain\Invoices\Enums\InvoiceStatus;
use App\Domain\Invoices\Services\InvoiceNumberGenerator;
use App\Models\Invoice;

class InvoiceObserver
{
    public function __construct(
        protected InvoiceNumberGenerator $generator
    ) {}

    public function updating(Invoice $invoice): void
    {
        // Cek apakah status berubah jadi SENT dan nomor belum ada?
        if ($invoice->isDirty('status') &&
            $invoice->status === InvoiceStatus::Sent &&
            empty($invoice->invoice_number)
        ) {
            $invoice->invoice_number = $this->generator->generate($invoice->company);

            $metadata = $invoice->metadata ?? [];

            // Simpan snapshot client di metadata untuk immutability
            if (empty($metadata['client_snapshot']) && $invoice->client) {
                $metadata['client_snapshot'] = $invoice->client->only([
                    'id', 'name', 'email', 'phone', 'vat_number', 'address', 'city', 'postal_code', 'pic_name',
                ]);
            }

            // Simpan snapshot company di metadata untuk immutability
            if (empty($metadata['company_snapshot']) && $invoice->company) {
                $metadata['company_snapshot'] = $invoice->company->only([
                    'id', 'name', 'legal_name', 'email', 'phone', 'npwp', 'address', 'city', 'postal_code',
                    'bank_name', 'bank_account_number', 'bank_account_holder', 'bank_branch',
                ]);
            }

            $invoice->metadata = $metadata;
        }
    }
}
