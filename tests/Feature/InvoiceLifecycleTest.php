<?php

namespace Tests\Feature;

use App\Domain\Invoices\Enums\InvoiceStatus;
use App\Domain\Invoices\Services\InvoiceNumberGenerator;
use App\Models\Client;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Support\MoneyHelper;
use App\Support\TerbilangHelper;
use Brick\Money\Money;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class InvoiceLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_money_helper_formats_idr_correctly(): void
    {
        $money = Money::ofMinor(15000000, 'IDR');
        $formatted = MoneyHelper::format($money);

        $this->assertStringContainsString('150.000', $formatted);
        $this->assertStringContainsString('Rp', $formatted);

        $fromInt = MoneyHelper::fromInt(5000000);
        $this->assertStringContainsString('50.000', $fromInt);
    }

    public function test_terbilang_helper_converts_rupiah_accurately(): void
    {
        $this->assertSame('Satu Juta Lima Ratus Ribu Rupiah', TerbilangHelper::make(1500000));
        $this->assertSame('Dua Puluh Lima Juta Tujuh Ratus Lima Puluh Ribu Rupiah', TerbilangHelper::make(25750000));
        $this->assertSame('Nol Rupiah', TerbilangHelper::make(0));
    }

    public function test_invoice_number_generator_produces_sequential_numbers_with_company_prefix(): void
    {
        $company = Company::create([
            'name' => 'PT Nusantara Maju',
            'invoice_prefix' => 'FAC',
        ]);

        $generator = new InvoiceNumberGenerator();
        $year = date('Y');

        $num1 = $generator->generate($company);
        $num2 = $generator->generate($company);

        $this->assertSame("FAC/{$year}/0001", $num1);
        $this->assertSame("FAC/{$year}/0002", $num2);
    }

    public function test_invoice_finalization_assigns_number_and_snapshots(): void
    {
        $company = Company::create([
            'name' => 'PT Sumber Makmur',
            'legal_name' => 'PT Sumber Makmur Sejahtera',
            'npwp' => '01.234.567.8-001.000',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'PT Sumber Makmur',
            'invoice_prefix' => 'INV',
        ]);

        $client = Client::create([
            'company_id' => $company->id,
            'name' => 'PT Acme Global',
            'email' => 'finance@acme.com',
            'vat_number' => '02.345.678.9-002.000',
        ]);

        $invoice = Invoice::create([
            'company_id' => $company->id,
            'client_id' => $client->id,
            'status' => InvoiceStatus::Draft,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'subtotal_amount' => 10000000,
            'tax_rate' => 11.00,
            'tax_amount' => 1100000,
            'total_amount' => 11100000,
            'currency' => 'IDR',
        ]);

        $this->assertNull($invoice->invoice_number);
        $this->assertTrue($invoice->isEditable());

        // Finalize invoice by updating status to Sent
        $invoice->update([
            'status' => InvoiceStatus::Sent,
            'sent_at' => now(),
        ]);

        $invoice->refresh();

        $this->assertNotNull($invoice->invoice_number);
        $this->assertStringStartsWith('INV/', $invoice->invoice_number);
        $this->assertFalse($invoice->isEditable());
        
        // Assert snapshots were captured
        $this->assertNotNull($invoice->metadata['client_snapshot']);
        $this->assertSame('PT Acme Global', $invoice->metadata['client_snapshot']['name']);
        $this->assertNotNull($invoice->metadata['company_snapshot']);
        $this->assertSame('PT Sumber Makmur', $invoice->metadata['company_snapshot']['name']);
    }

    public function test_sent_invoice_cannot_be_modified(): void
    {
        $client = Client::create(['name' => 'Client A', 'email' => 'a@test.com']);
        $invoice = Invoice::create([
            'client_id' => $client->id,
            'status' => InvoiceStatus::Draft,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'total_amount' => 5000000,
        ]);

        $invoice->update(['status' => InvoiceStatus::Sent]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Invoice sudah dikirim dan tidak bisa diedit lagi!');

        $invoice->update(['total_amount' => 9999999]);
    }

    public function test_invoice_balance_calculation_with_payments(): void
    {
        $client = Client::create(['name' => 'Client C']);
        $invoice = Invoice::create([
            'client_id' => $client->id,
            'status' => InvoiceStatus::Draft,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'total_amount' => 10000000, // 100,000 IDR
            'currency' => 'IDR',
        ]);

        Payment::create([
            'invoice_id' => $invoice->id,
            'amount' => 4000000, // 40,000 IDR paid
            'paid_at' => now(),
            'method' => 'Transfer Bank',
        ]);

        $balance = $invoice->balance;

        $this->assertInstanceOf(Money::class, $balance);
        $this->assertSame(6000000, $balance->getMinorAmount()->toInt());
    }

    public function test_authenticated_user_can_access_dashboard_and_create_invoice(): void
    {
        $user = User::factory()->create(['name' => 'Owner']);
        $company = $user->currentCompany();

        $client = Client::create([
            'company_id' => $company->id,
            'name' => 'Client Test Corp',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Dashboard Ringkasan');

        $response = $this->actingAs($user)
            ->post(route('invoices.store'), [
                'client_id' => $client->id,
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(14)->toDateString(),
                'tax_rate' => 11.0,
                'items' => [
                    [
                        'description' => 'Jasa Pembuatan Software Enterprise',
                        'quantity' => 1,
                        'unit' => 'Paket',
                        'unit_price' => 20000000, // 20 Juta Rp
                        'discount_percent' => 0,
                    ],
                ],
            ]);

        $invoice = Invoice::where('client_id', $client->id)->first();
        $this->assertNotNull($invoice);
        $response->assertRedirect(route('invoices.show', $invoice));

        // Subtotal = 20,000,000 * 100 = 2,000,000,000 cents
        $this->assertSame(2000000000, $invoice->subtotal_amount->getMinorAmount()->toInt());
        // Tax 11% = 220,000,000 cents
        $this->assertSame(220000000, $invoice->tax_amount->getMinorAmount()->toInt());
        // Total = 2,220,000,000 cents (22.2 Juta Rp)
        $this->assertSame(2220000000, $invoice->total_amount->getMinorAmount()->toInt());
    }

    public function test_public_signed_verification_route(): void
    {
        $client = Client::create(['name' => 'PT Verification', 'email' => 'verify@test.com']);
        $invoice = Invoice::create([
            'client_id' => $client->id,
            'status' => InvoiceStatus::Draft,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'total_amount' => 5000000,
        ]);

        $invoice->update(['status' => InvoiceStatus::Sent]);

        // Access without signed URL -> 403 Forbidden
        $responseUnsigned = $this->get("/verify/invoice/{$invoice->id}");
        $responseUnsigned->assertStatus(403);

        // Access with valid signature
        $signedUrl = URL::signedRoute('invoice.public.view', ['invoice' => $invoice->id]);
        $responseSigned = $this->get($signedUrl);
        $responseSigned->assertStatus(200);
        $responseSigned->assertSee('Dokumen Resmi Terverifikasi');
        $responseSigned->assertSee('PT Verification');
        $responseSigned->assertSee($invoice->invoice_number);
    }

    public function test_pdf_action_returns_responsable_without_type_error(): void
    {
        $client = Client::create(['name' => 'PDF Client']);
        $invoice = Invoice::create([
            'client_id' => $client->id,
            'status' => InvoiceStatus::Draft,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'total_amount' => 5000000,
        ]);

        $action = app(\App\Domain\Invoices\Actions\DownloadInvoicePdfAction::class);
        $result = $action->execute($invoice);

        $this->assertInstanceOf(\Illuminate\Contracts\Support\Responsable::class, $result);
    }

    public function test_pdf_blade_view_renders_cleanly_with_snapshots(): void
    {
        $company = Company::create([
            'name' => 'PT Test Corp',
            'bank_name' => 'BCA',
            'bank_account_number' => '12345678',
        ]);
        $client = Client::create(['name' => 'Client Test', 'company_id' => $company->id]);
        $invoice = Invoice::create([
            'company_id' => $company->id,
            'client_id' => $client->id,
            'status' => InvoiceStatus::Draft,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'total_amount' => 5000000,
        ]);
        $invoice->update(['status' => InvoiceStatus::Sent]);

        // Render blade view with snapshots
        $renderedHtml = view('pdf.invoice', [
            'invoice' => $invoice->load(['items']),
            'company' => $invoice->metadata['company_snapshot'] ?? [],
            'client' => $invoice->metadata['client_snapshot'] ?? [],
            'terbilang' => 'Lima Puluh Ribu Rupiah',
            'qrSvg' => '<svg></svg>',
            'verifyUrl' => 'http://localhost/verify',
        ])->render();

        $this->assertStringContainsString('INVOICE', $renderedHtml);
        $this->assertStringContainsString('PT Test Corp', $renderedHtml);
        $this->assertStringContainsString('Client Test', $renderedHtml);
    }
}
