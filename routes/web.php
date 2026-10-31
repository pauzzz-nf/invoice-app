<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CompanySettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\Invoices\DownloadInvoicePdfController;
use App\Http\Controllers\Invoices\PublicInvoiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

// Public Verification Route (Wajib Signed & Rate Limited untuk mencegah DoS)
Route::get('/verify/invoice/{invoice}', [PublicInvoiceController::class, 'show'])
    ->middleware(['signed', 'throttle:60,1'])
    ->name('invoice.public.view');

// Authentication Routes (Rate limited anti brute-force)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Protected App Routes
Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Invoices
    Route::resource('invoices', InvoiceController::class);
    Route::post('/invoices/{invoice}/finalize', [InvoiceController::class, 'finalize'])->name('invoices.finalize');
    
    // PDF Generation (Throttled untuk mitigasi konsumsi resource CPU/Chromium DoS)
    Route::get('/invoices/{invoice}/pdf', DownloadInvoicePdfController::class)
        ->middleware('throttle:20,1')
        ->name('invoices.pdf.download');

    // Payments
    Route::post('/invoices/{invoice}/payments', [PaymentController::class, 'store'])->name('payments.store');

    // Master Data
    Route::resource('clients', ClientController::class)->except(['create', 'show', 'edit']);
    Route::resource('products', ProductController::class)->except(['create', 'show', 'edit']);

    // Company Settings
    Route::get('/settings/company', [CompanySettingController::class, 'edit'])->name('settings.company.edit');
    Route::put('/settings/company', [CompanySettingController::class, 'update'])->name('settings.company.update');
});
