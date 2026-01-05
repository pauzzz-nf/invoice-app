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
            $invoice->invoice_number = $this->generator->generate();
        }
    }
}
