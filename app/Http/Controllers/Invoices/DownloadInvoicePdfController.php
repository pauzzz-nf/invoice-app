<?php

declare(strict_types=1);

namespace App\Http\Controllers\Invoices;

use App\Domain\Invoices\Actions\DownloadInvoicePdfAction;
use App\Models\Invoice;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

final class DownloadInvoicePdfController
{
    public function __invoke(Invoice $invoice, DownloadInvoicePdfAction $action): Response|Responsable
    {
        // Otorisasi Kepemilikan Dokumen (Anti-IDOR pada file PDF)
        Gate::authorize('view', $invoice);

        return $action->execute($invoice);
    }
}
