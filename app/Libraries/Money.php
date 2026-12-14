<?php

declare(strict_types=1);

namespace App\Libraries;

use DomainException;

/**
 * Exact decimal handling for money and quantities.
 *
 * Money is held as integer paise (2 places) and quantities/percentages as
 * integer thousandths (3 places), matching DECIMAL(14,2) and DECIMAL(14,3).
 * No floating-point arithmetic touches accounting values.
 */
final class Money
{
    /** Decimal string/number with up to 2 places to integer paise (half-up). */
    public static function toPaise(mixed $value): int
    {
        return self::scaled($value, 2);
    }

    /** Decimal string/number with up to 3 places to integer thousandths (half-up). */
    public static function toMilli(mixed $value): int
    {
        return self::scaled($value, 3);
    }

    public static function fromPaise(int $paise): string
    {
        return self::unscaled($paise, 2);
    }

    public static function fromMilli(int $milli): string
    {
        return self::unscaled($milli, 3);
    }

    /** Value of quantity (milli) x unit price (paise), in paise. */
    public static function extend(int $quantityMilli, int $ratePaise): int
    {
        return self::divRound($quantityMilli * $ratePaise, 1000);
    }

    /** Percentage (milli-percent) of an amount in paise. */
    public static function percentOf(int $amountPaise, int $percentMilli): int
    {
        return self::divRound($amountPaise * $percentMilli, 100_000);
    }

    /** Integer division rounding half away from zero. */
    public static function divRound(int $numerator, int $denominator): int
    {
        $quotient  = intdiv($numerator, $denominator);
        $remainder = $numerator % $denominator;

        if (abs($remainder) * 2 >= $denominator) {
            $quotient += $numerator >= 0 ? 1 : -1;
        }

        return $quotient;
    }

    private static function scaled(mixed $value, int $places): int
    {
        if (is_int($value)) {
            return $value * (10 ** $places);
        }

        $string = trim((string) $value);

        if ($string === '') {
            return 0;
        }

        if (preg_match('/^(-)?(\d*)(?:\.(\d*))?$/', $string, $m) !== 1 || ($m[2] === '' && ($m[3] ?? '') === '')) {
            throw new DomainException(lang('DFMS.sales.error.invalid_number', [$string]));
        }

        $whole    = $m[2] === '' ? '0' : $m[2];
        $fraction = $m[3] ?? '';

        if (strlen(ltrim($whole, '0')) > 12) {
            throw new DomainException(lang('DFMS.sales.error.invalid_number', [$string]));
        }

        $kept   = str_pad(substr($fraction, 0, $places), $places, '0');
        $result = (int) $whole * (10 ** $places) + (int) $kept;

        if (strlen($fraction) > $places && (int) $fraction[$places] >= 5) {
            $result++;
        }

        return ($m[1] ?? '') === '-' ? -$result : $result;
    }

    private static function unscaled(int $value, int $places): string
    {
        $sign  = $value < 0 ? '-' : '';
        $abs   = abs($value);
        $scale = 10 ** $places;

        return $sign . intdiv($abs, $scale) . '.' . str_pad((string) ($abs % $scale), $places, '0', STR_PAD_LEFT);
    }
}
