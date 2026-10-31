<?php

declare(strict_types=1);

namespace App\Support;

final class TerbilangHelper
{
    private static array $words = [
        '',
        'Satu',
        'Dua',
        'Tiga',
        'Empat',
        'Lima',
        'Enam',
        'Tujuh',
        'Delapan',
        'Sembilan',
        'Sepuluh',
        'Sebelas',
    ];

    public static function make(int|float $number, string $suffix = 'Rupiah'): string
    {
        $number = (int) floor(abs($number));

        if ($number === 0) {
            return 'Nol ' . $suffix;
        }

        $result = preg_replace('/\s+/', ' ', trim(self::convert($number)));

        return $suffix ? "{$result} {$suffix}" : $result;
    }

    private static function convert(int $n): string
    {
        if ($n < 12) {
            return self::$words[$n] . ' ';
        }

        if ($n < 20) {
            return self::convert($n - 10) . 'Belas ';
        }

        if ($n < 100) {
            return self::$words[(int) ($n / 10)] . ' Puluh ' . self::convert($n % 10);
        }

        if ($n < 200) {
            return 'Seratus ' . self::convert($n - 100);
        }

        if ($n < 1000) {
            return self::$words[(int) ($n / 100)] . ' Ratus ' . self::convert($n % 100);
        }

        if ($n < 2000) {
            return 'Seribu ' . self::convert($n - 1000);
        }

        if ($n < 1000000) {
            return self::convert((int) ($n / 1000)) . 'Ribu ' . self::convert($n % 1000);
        }

        if ($n < 1000000000) {
            return self::convert((int) ($n / 1000000)) . 'Juta ' . self::convert($n % 1000000);
        }

        if ($n < 1000000000000) {
            return self::convert((int) ($n / 1000000000)) . 'Miliar ' . self::convert($n % 1000000000);
        }

        return self::convert((int) ($n / 1000000000000)) . 'Triliun ' . self::convert($n % 1000000000000);
    }
}
