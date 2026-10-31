<?php

declare(strict_types=1);

namespace App\Domain\Invoices\Actions;

use App\Models\Invoice;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Support\Facades\URL;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpFoundation\Response;
use function Spatie\LaravelPdf\Support\pdf;

final class DownloadInvoicePdfAction
{
    public function execute(Invoice $invoice): Response|Responsable
    {
        // 1. Buat URL Publik yang sudah ditandatangani (Valid Signature)
        $verifyUrl = URL::signedRoute('invoice.public.view', ['invoice' => $invoice->id]);

        // 2. Generate QR Code bentuk SVG
        $qrSvg = QrCode::size(100)->generate($verifyUrl);

        // 3. Nama file PDF
        $fileName = str_replace('/', '-', $invoice->invoice_number ?? 'DRAFT') . '.pdf';

        $amountInRupiah = $invoice->total_amount ? (int) ($invoice->total_amount->getMinorAmount()->toInt() / 100) : 0;
        $terbilang = \App\Support\TerbilangHelper::make($amountInRupiah);

        $companyData = $invoice->metadata['company_snapshot']
            ?? ($invoice->company ? $invoice->company->toArray() : []);

        $clientData = $invoice->metadata['client_snapshot']
            ?? ($invoice->client ? $invoice->client->toArray() : []);

        return pdf()
            ->view('pdf.invoice', [
                'invoice' => $invoice->load(['items']),
                'company' => $companyData,
                'client' => $clientData,
                'terbilang' => $terbilang,
                'qrSvg' => $qrSvg,
                'verifyUrl' => $verifyUrl,
            ])
            ->name($fileName)
            ->download(); // Paksa download
    }
}
