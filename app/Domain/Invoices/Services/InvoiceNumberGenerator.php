<?php

declare(strict_types=1);

namespace App\Domain\Invoices\Services;

use App\Models\Company;
use App\Models\InvoiceSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class InvoiceNumberGenerator
{
    public function generate(?Company $company = null): string
    {
        $year = (int) date('Y');
        $companyId = $company?->id;
        $prefix = $company?->invoice_prefix ?: 'INV';

        return DB::transaction(function () use ($year, $companyId, $prefix) {
            // Cari record sequence untuk tahun & company ini
            $sequence = InvoiceSequence::query()
                ->where('year', $year)
                ->where('company_id', $companyId)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                $sequence = InvoiceSequence::create([
                    'year' => $year,
                    'company_id' => $companyId,
                    'last_number' => 0,
                ]);

                // Pastikan ter-lock setelah dibuat jika baru dibuat
                $sequence = InvoiceSequence::query()
                    ->where('year', $year)
                    ->where('company_id', $companyId)
                    ->lockForUpdate()
                    ->first();
            }

            // Increment nomor dan refresh nilai model
            $sequence->increment('last_number');
            $sequence->refresh();

            // Format: INV/2026/0001
            $number = Str::padLeft((string) $sequence->last_number, 4, '0');

            return "{$prefix}/{$year}/{$number}";
        });
    }
}


