<?php

namespace Tests\Feature;

use App\Domain\Invoices\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SecurityAndLogicAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_cannot_view_or_manipulate_other_company_invoice_anti_idor(): void
    {
        $userA = User::factory()->create();
        $companyA = $userA->currentCompany();

        $userB = User::factory()->create();
        $companyB = $userB->currentCompany();

        $clientB = Client::create([
            'company_id' => $companyB->id,
            'name' => 'Client B PT',
        ]);

        $invoiceB = Invoice::create([
            'company_id' => $companyB->id,
            'client_id' => $clientB->id,
            'status' => InvoiceStatus::Draft,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'total_amount' => 1000000,
        ]);

        // User A tries to view User B's invoice -> 403 Forbidden
        $this->actingAs($userA)
            ->get(route('invoices.show', $invoiceB))
            ->assertStatus(403);

        // User A tries to download User B's PDF -> 403 Forbidden
        $this->actingAs($userA)
            ->get(route('invoices.pdf.download', $invoiceB))
            ->assertStatus(403);

        // User A tries to finalize User B's invoice -> 403 Forbidden
        $this->actingAs($userA)
            ->post(route('invoices.finalize', $invoiceB))
            ->assertStatus(403);

        // User A tries to delete User B's invoice -> 403 Forbidden
        $this->actingAs($userA)
            ->delete(route('invoices.destroy', $invoiceB))
            ->assertStatus(403);
    }

    public function test_tenant_cannot_create_invoice_using_another_tenant_client(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $companyB = $userB->currentCompany();

        $clientB = Client::create([
            'company_id' => $companyB->id,
            'name' => 'Foreign Client',
        ]);

        // User A tries to create invoice linking Client B
        $response = $this->actingAs($userA)
            ->post(route('invoices.store'), [
                'client_id' => $clientB->id,
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(14)->toDateString(),
                'tax_rate' => 11.0,
                'items' => [
                    [
                        'description' => 'Attempted Cross-tenant billing',
                        'quantity' => 1,
                        'unit' => 'Unit',
                        'unit_price' => 500000,
                    ],
                ],
            ]);

        $response->assertSessionHasErrors('client_id');
    }

    public function test_payment_cannot_be_recorded_on_draft_invoice(): void
    {
        $user = User::factory()->create();
        $company = $user->currentCompany();
        $client = Client::create(['company_id' => $company->id, 'name' => 'Test Client']);

        $invoice = Invoice::create([
            'company_id' => $company->id,
            'client_id' => $client->id,
            'status' => InvoiceStatus::Draft,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'total_amount' => 5000000,
        ]);

        $response = $this->actingAs($user)
            ->post(route('payments.store', $invoice), [
                'amount' => 20000,
                'paid_at' => now()->toDateString(),
                'method' => 'Transfer BCA',
            ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_payment_amount_cannot_exceed_remaining_balance(): void
    {
        $user = User::factory()->create();
        $company = $user->currentCompany();
        $client = Client::create(['company_id' => $company->id, 'name' => 'Test Client']);

        $invoice = Invoice::create([
            'company_id' => $company->id,
            'client_id' => $client->id,
            'status' => InvoiceStatus::Sent,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'total_amount' => 5000000, // 50,000 IDR
        ]);

        // Attempt to pay 60,000 IDR (more than 50,000 total balance)
        $response = $this->actingAs($user)
            ->post(route('payments.store', $invoice), [
                'amount' => 60000,
                'paid_at' => now()->toDateString(),
                'method' => 'Transfer BCA',
            ]);

        $response->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_login_rate_limiter_blocks_brute_force_attempts(): void
    {
        RateLimiter::clear('attacker@test.com|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'attacker@test.com',
                'password' => 'wrong-pass',
            ])->assertSessionHasErrors('email');
        }

        // 6th attempt must trigger rate limit error message
        $response = $this->post('/login', [
            'email' => 'attacker@test.com',
            'password' => 'wrong-pass',
        ]);

        $response->assertSessionHasErrors('email');
        $errorMessage = session('errors')->first('email');
        $this->assertStringContainsString('Terlalu banyak percobaan masuk yang gagal', $errorMessage);
    }

    public function test_tampered_signed_public_url_is_rejected(): void
    {
        $client = Client::create(['name' => 'Public Verify Test']);
        $invoice = Invoice::create([
            'client_id' => $client->id,
            'status' => InvoiceStatus::Sent,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'total_amount' => 100000,
        ]);

        $validUrl = URL::signedRoute('invoice.public.view', ['invoice' => $invoice->id]);
        $tamperedUrl = $validUrl . 'extra_tamper=1';

        $this->get($tamperedUrl)->assertStatus(403);
    }
}
