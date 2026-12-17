<?php

namespace App\Support;

/**
 * All money in AuraCinema is stored and calculated as whole integer "cents"
 * (1 rupee = 100 cents). Floats are never used for amounts, so there are no
 * rounding errors. Only this class turns cents into text for people to read.
 */
final class Money
{
    /** Rupees (int|float|numeric string) to cents, rounded to the nearest cent. */
    public static function toCents(int|float|string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /** Cents to a plain rupee number, e.g. 25050 -> 250.5 */
    public static function fromCents(int $cents): float
    {
        return $cents / 100;
    }

    /** "Rs. 250" for whole rupees, "Rs. 250.50" when there are cents. */
    public static function format(int $cents, string $currency = 'LKR'): string
    {
        $prefix = strtoupper($currency) === 'LKR' ? 'Rs. ' : strtoupper($currency).' ';
        $whole = intdiv(abs($cents), 100);
        $rest = abs($cents) % 100;
        $sign = $cents < 0 ? '-' : '';
        $text = number_format($whole);

        if ($rest !== 0) {
            $text .= '.'.str_pad((string) $rest, 2, '0', STR_PAD_LEFT);
        }

        return $prefix.$sign.$text;
    }

    /** Whole rupees for old app builds that only know price_*_lkr. */
    public static function wholeUnits(int $cents): int
    {
        return (int) round($cents / 100);
    }
}
