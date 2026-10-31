<?php

namespace Database\Seeders;

use App\Domain\Invoices\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Fauziah Nurul', 'password' => bcrypt('password')]
        );

        $company = Company::firstOrCreate(
            ['user_id' => $user->id],
            [
                'name' => 'PT Solusi Teknologi Nusantara',
                'legal_name' => 'PT Solusi Teknologi Nusantara Tbk.',
                'email' => 'billing@solusiteknologi.co.id',
                'phone' => '+62 21 555-0199',
                'npwp' => '01.345.678.9-021.000',
                'address' => 'Sudirman Central Business District (SCBD) Lot 28, Jl. Jend. Sudirman Kav 52-53',
                'city' => 'Jakarta Selatan',
                'postal_code' => '12190',
                'bank_name' => 'Bank Central Asia (BCA)',
                'bank_account_number' => '883-098-7712',
                'bank_account_holder' => 'PT Solusi Teknologi Nusantara',
                'bank_branch' => 'KCP Sudirman Tower',
                'invoice_prefix' => 'INV',
                'default_tax_rate' => 11.00,
                'invoice_footer_notes' => 'Pembayaran harap ditransfer ke rekening resmi atas nama PT Solusi Teknologi Nusantara. Bukti transfer mohon diunggah atau dikirimkan ke billing@solusiteknologi.co.id.',
            ]
        );

        $client1 = Client::firstOrCreate(
            ['name' => 'PT Telekomunikasi Indonesia'],
            [
                'company_id' => $company->id,
                'email' => 'finance.vendor@telkom.co.id',
                'phone' => '021-5240123',
                'pic_name' => 'Bambang Setyawan (Head of Procurement)',
                'vat_number' => '01.000.013.1-093.000',
                'address' => 'Telkom Landmark Tower, Jl. Jend. Gatot Subroto Kav. 52',
                'city' => 'Jakarta Selatan',
                'postal_code' => '12710',
            ]
        );

        $client2 = Client::firstOrCreate(
            ['name' => 'PT Astra International Tbk'],
            [
                'company_id' => $company->id,
                'email' => 'ap.invoicing@astra.co.id',
                'phone' => '021-6522555',
                'pic_name' => 'Dewi Lestari (Finance Manager)',
                'vat_number' => '01.000.123.4-054.000',
                'address' => 'Menara Astra Lt. 55, Jl. Jend. Sudirman Kav. 5-6',
                'city' => 'Jakarta Pusat',
                'postal_code' => '10220',
            ]
        );

        Product::firstOrCreate(
            ['name' => 'Pengembangan Sistem ERP & Integrasi API'],
            [
                'company_id' => $company->id,
                'sku' => 'SRV-ERP-01',
                'unit' => 'Paket',
                'price' => 7500000000, // Rp 75.000.000
            ]
        );

        Product::firstOrCreate(
            ['name' => 'Audit Keamanan Siber & Penetration Testing'],
            [
                'company_id' => $company->id,
                'sku' => 'SRV-SEC-02',
                'unit' => 'Siklus',
                'price' => 3500000000, // Rp 35.000.000
            ]
        );

        Product::firstOrCreate(
            ['name' => 'Maintenance & SLA Support Bulanan'],
            [
                'company_id' => $company->id,
                'sku' => 'SRV-SLA-03',
                'unit' => 'Bulan',
                'price' => 1250000000, // Rp 12.500.000
            ]
        );

        // Buat 1 invoice contoh yang sudah dikirim (Sent)
        if (Invoice::where('company_id', $company->id)->count() === 0) {
            $inv = Invoice::create([
                'company_id' => $company->id,
                'client_id' => $client1->id,
                'status' => InvoiceStatus::Draft,
                'issue_date' => now()->subDays(5)->toDateString(),
                'due_date' => now()->addDays(9)->toDateString(),
                'po_number' => 'PO-TELKOM/2026/X-99',
                'tax_rate' => 11.00,
                'subtotal_amount' => 7500000000,
                'tax_amount' => 825000000,
                'total_amount' => 8325000000, // Rp 83.250.000
                'currency' => 'IDR',
                'notes' => 'Faktur penagihan termin 1 implementasi sistem ERP.',
            ]);

            $inv->items()->create([
                'description' => 'Pengembangan Sistem ERP & Integrasi API (Termin 1)',
                'quantity' => 1,
                'unit' => 'Paket',
                'unit_price' => 7500000000,
                'discount_percent' => 0,
                'subtotal' => 7500000000,
            ]);

            // Finalize & Sent
            $inv->update([
                'status' => InvoiceStatus::Sent,
                'sent_at' => now(),
            ]);

            // Catat pembayaran sebagian (DP Rp 30 Juta)
            $inv->payments()->create([
                'amount' => 3000000000,
                'paid_at' => now()->subDays(2),
                'method' => 'Transfer Bank',
                'reference' => 'BCA-REF-998124',
            ]);
        }
    }
}
