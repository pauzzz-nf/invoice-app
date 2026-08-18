<?php

use App\Http\Controllers\Invoices\DownloadInvoicePdfController;
use App\Http\Controllers\PublicInvoiceController;
use Illuminate\Support\Facades\Route;

// Route Download PDF (Hanya user login)
Route::middleware('auth')->group(function () {
    Route::get('/invoices/{invoice}/pdf', DownloadInvoicePdfController::class)
        ->name('invoices.pdf.download');
});

// Route Public Verification (Wajib Signed & Valid Signature)
Route::get('/verify/invoice/{invoice}', [PublicInvoiceController::class, 'show'])
    ->middleware('signed') // Middleware bawaan Laravel
    ->name('invoice.public.view');

