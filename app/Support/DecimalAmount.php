<?php

namespace App\Support;

use InvalidArgumentException;

final class DecimalAmount
{
    public static function cents(string $amount): int
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount)) {
            throw new InvalidArgumentException('Amounts must be nonnegative with at most two decimal places.');
        }
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $whole = ltrim($whole, '0');
        if (strlen($whole) > 8) {
            throw new InvalidArgumentException('Amount exceeds the supported maximum.');
        }

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    public static function format(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
