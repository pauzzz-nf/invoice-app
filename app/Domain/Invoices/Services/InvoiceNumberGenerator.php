<?php

declare(strict_types=1);

namespace App\Domain\Invoices\Services;

use App\Models\InvoiceSequence;
use Illuminate\Support\Str;

final class InvoiceNumberGenerator
{
    public function generate(): string
    {
        $year = (int) date('Y');

        // Cari record tahun ini, lock biar gak balapan (race condition)
        $sequence = InvoiceSequence::query()
            ->where('year', $year)
            ->lockForUpdate()
            ->first();

        if (! $sequence) {
            $sequence = InvoiceSequence::create([
                'year' => $year,
                'last_number' => 0,
            ]);
        }

        // Increment nomor
        $sequence->increment('last_number');

        // Format: INV/2026/0001
        $number = Str::padLeft((string) $sequence->last_number, 4, '0');

        return "INV/{$year}/{$number}";
    }
}
