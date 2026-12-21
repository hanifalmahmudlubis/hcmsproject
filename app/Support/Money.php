<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * Aritmetika rupiah tanpa float (rules/payroll.md). Desimal (tarif %, faktor) dibawa sebagai string
 * lalu diskalakan ×1.000.000 ke integer; pembulatan round half up (menjauhi nol) di satu tempat: mulDiv.
 */
final class Money
{
    public const SCALE = 1_000_000;

    /** "3.7" → 3_700_000; maksimal 6 digit desimal. */
    public static function scale(string|int $decimal): int
    {
        $decimal = (string) $decimal;
        if (! preg_match('/^(-?)(\d+)(?:\.(\d{1,6}))?$/', $decimal, $m)) {
            throw new InvalidArgumentException("Desimal tidak valid: $decimal");
        }
        $value = (int) $m[2] * self::SCALE + (int) str_pad($m[3] ?? '', 6, '0');

        return $m[1] === '-' ? -$value : $value;
    }

    /** round_half_up(a × num / den). */
    public static function mulDiv(int $a, int $num, int $den): int
    {
        if ($den <= 0) {
            throw new InvalidArgumentException('Pembagi harus positif.');
        }
        $p = $a * $num;
        $q = intdiv(abs($p), $den);
        if ((abs($p) % $den) * 2 >= $den) {
            $q++;
        }

        return $p < 0 ? -$q : $q;
    }

    /** amount × percent% — mis. percent(10_000_000, '1') = 100_000. */
    public static function percent(int $amount, string|int $percent): int
    {
        return self::mulDiv($amount, self::scale($percent), 100 * self::SCALE);
    }

    /** amount × faktor — mis. factor(1_000_000, '1.2') = 1_200_000. */
    public static function factor(int $amount, string|int $factor): int
    {
        return self::mulDiv($amount, self::scale($factor), self::SCALE);
    }
}
