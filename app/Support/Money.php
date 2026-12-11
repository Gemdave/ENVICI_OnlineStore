<?php

namespace App\Support;

class Money
{
    // Format cents as "R 1,234.56".
    public static function fmt(?int $cents): string
    {
        return 'R '.number_format(($cents ?? 0) / 100, 2, '.', ',');
    }

    // Convert a rand amount entered by a user (e.g. "19.99") into whole cents.
    public static function toCents(mixed $value): int
    {
        return (int) round(((float) $value) * 100);
    }

    // Convert a percentage entered by a user (e.g. "12.5") into basis points (1250).
    public static function pctToBp(mixed $value): int
    {
        return (int) round(((float) $value) * 100);
    }

    // Format basis points as a percentage string (1250 -> "12.5%").
    public static function bpFmt(int $bp): string
    {
        return rtrim(rtrim(number_format($bp / 100, 2, '.', ''), '0'), '.').'%';
    }

    // Calculate a percentage (in basis points) of an amount in cents, rounded half-up to a whole cent.
    public static function pctOf(int $cents, int $bp): int
    {
        return intdiv($cents * $bp * 2 + 10000, 20000);
    }
}
