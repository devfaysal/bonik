<?php

namespace App\Support;

use App\Models\BusinessSetting;

class Money
{
    /** Convert a validated nonnegative decimal amount to its minor units. */
    public static function minor(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    public static function format(int $minor, ?string $currency = null): string
    {
        $sign = $minor < 0 ? '-' : '';
        $whole = number_format(abs(intdiv($minor, 100)));
        $fraction = str_pad((string) abs($minor % 100), 2, '0', STR_PAD_LEFT);

        $currency ??= app(BusinessSetting::class)->currency;

        return $currency." $sign$whole.$fraction";
    }
}
