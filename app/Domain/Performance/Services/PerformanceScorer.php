<?php

declare(strict_types=1);

namespace App\Domain\Performance\Services;

use App\Domain\Performance\Enums\KpiPolarity;
use App\Domain\Performance\Enums\PerformanceCategory;

/**
 * Hitung skor KPI dengan integer (tanpa float): nilai desimal string di-skala ke bilangan bulat.
 * Skor item = realisasi/target ×100 (LOWER_BETTER: target/realisasi ×100), dibatasi 0..120.
 */
class PerformanceScorer
{
    public const MAX_SCORE = 120;

    /** Ambang kategori bawaan bila payroll_settings key `performance` belum ada. TODO(verify): kebijakan perusahaan. */
    public const DEFAULT_THRESHOLDS = ['ISTIMEWA' => '90', 'BAIK' => '75', 'CUKUP' => '60'];

    /** "12.5" → 1250 (skala 2). Hanya untuk string desimal terformat. */
    public static function scaled(string|int|float $value, int $scale): int
    {
        $s = is_float($value) ? sprintf('%.'.$scale.'f', $value) : (string) $value;
        [$int, $frac] = array_pad(explode('.', ltrim($s, '+'), 2), 2, '');
        $neg = str_starts_with($int, '-');
        $n = (int) ltrim($int, '-') * 10 ** $scale + (int) str_pad(substr($frac, 0, $scale), $scale, '0');

        return $neg ? -$n : $n;
    }

    /** Skor item dalam string "xxx.yy" (0..120). */
    public function itemScore(string|int|float $target, string|int|float $actual, KpiPolarity $polarity): string
    {
        $t = self::scaled($target, 2);
        $a = self::scaled($actual, 2);
        $num = $polarity === KpiPolarity::HIGHER_BETTER ? $a : $t;
        $den = $polarity === KpiPolarity::HIGHER_BETTER ? $t : $a;
        $cents = $den <= 0 ? ($num > 0 ? self::MAX_SCORE * 100 : 0) // LOWER_BETTER realisasi 0 = capai penuh
            : intdiv(2 * $num * 10000 + $den, 2 * $den);

        return self::fmt(max(0, min(self::MAX_SCORE * 100, $cents)));
    }

    /**
     * Total = Σ skor × bobot / 100 (dibulatkan setengah ke atas, 2 desimal).
     *
     * @param  iterable<array{score: string, weight: string}>  $items
     */
    public function total(iterable $items): string
    {
        $sum = 0;
        foreach ($items as $i) {
            $sum += self::scaled($i['score'], 2) * self::scaled($i['weight'], 4); // skala 1e6
        }

        return self::fmt(intdiv($sum + 500_000, 1_000_000)); // skor×100 · bobot×1e4 = sen skor × 1e6
    }

    /** @param  array<string, string>|null  $thresholds */
    public function category(string $score, ?array $thresholds = null): PerformanceCategory
    {
        $t = $thresholds ?? self::DEFAULT_THRESHOLDS;
        $s = self::scaled($score, 2);
        foreach ([PerformanceCategory::ISTIMEWA, PerformanceCategory::BAIK, PerformanceCategory::CUKUP] as $c) {
            if ($s >= self::scaled($t[$c->value], 2)) {
                return $c;
            }
        }

        return PerformanceCategory::KURANG;
    }

    private static function fmt(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
