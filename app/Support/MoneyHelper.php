<?php

declare(strict_types=1);

namespace App\Support;

use Brick\Money\Money;
use NumberFormatter;

final class MoneyHelper
{
    public static function format(?Money $money): string
    {
        if (! $money) {
            return 'Rp 0';
        }

        // Format ke Indonesia, paksa tanpa desimal (koma nol-nol hilang)
        $formatter = new NumberFormatter('id_ID', NumberFormatter::CURRENCY);
        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 0);
        $formatter->setSymbol(NumberFormatter::CURRENCY_SYMBOL, 'Rp ');

        return $money->formatWith($formatter);
    }

    // Helper cepat buat konversi integer database ke string terformat
    public static function fromInt(int $amount, string $currency = 'IDR'): string
    {
        return self::format(Money::ofMinor($amount, $currency));
    }
}
