<?php

declare(strict_types=1);

namespace App\Domain\Invoices\Actions;

use App\Models\Invoice;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use function Spatie\LaravelPdf\Support\pdf;

final class DownloadInvoicePdfAction
{
    public function execute(Invoice $invoice): Response
    {
        // 1. Buat URL Publik yang sudah ditandatangani (Valid Signature)
        $verifyUrl = URL::signedRoute('invoice.public.view', ['invoice' => $invoice->id]);

        // 2. Generate QR Code bentuk SVG
        $qrSvg = QrCode::size(100)->generate($verifyUrl);

        // 3. Nama file PDF
        $fileName = str_replace('/', '-', $invoice->invoice_number ?? 'DRAFT') . '.pdf';

        return pdf()
            ->view('pdf.invoice', [
                'invoice' => $invoice,
                'client' => $invoice->metadata['client_snapshot'] ?? $invoice->client,
                'qrSvg' => $qrSvg,
                'verifyUrl' => $verifyUrl,
            ])
            ->name($fileName)
            ->download(); // Paksa download
    }
}
