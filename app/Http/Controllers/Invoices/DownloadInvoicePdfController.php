<?php

declare(strict_types=1);

namespace App\Http\Controllers\Invoices;

use App\Domain\Invoices\Actions\DownloadInvoicePdfAction;
use App\Models\Invoice;
use Illuminate\Http\Response;

final class DownloadInvoicePdfController
{
    public function __invoke(Invoice $invoice, DownloadInvoicePdfAction $action): Response
    {
        return $action->execute($invoice);
    }
}
