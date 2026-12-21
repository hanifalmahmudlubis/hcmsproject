<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Calculators;

use App\Support\Money;

/**
 * §4.2 T_KIN = tarif_dasar[grade] × faktor_kinerja[kategori] × faktor_kehadiran (min 0).
 * Kategori = review FINAL terakhir; default setting bila belum ada (modul KPI Tahap 10).
 */
final class PerformanceAllowance implements ComponentCalculator
{
    public function __invoke(PayrollCalculation $calc): void
    {
        $base = (int) $calc->input['tukin_base'];
        if ($base <= 0) {
            return;
        }
        $setting = $calc->setting('tukin');
        $category = $calc->input['kpi_category'] ?? $setting['default_category'];
        $performance = $setting['performance_factors'][$category] ?? '1';

        // faktor_kehadiran = 1 − alpha × potongan% (dalam skala Money): dihitung integer agar tidak float.
        $attendance = max(0, Money::SCALE - intdiv((int) $calc->input['alpha_days'] * Money::scale($setting['absence_cut_percent_per_alpha']), 100));
        $amount = Money::mulDiv(Money::factor($base, $performance), $attendance, Money::SCALE);

        $calc->add('T_KIN', $amount, null, "$category × kehadiran ".intdiv($attendance * 100, Money::SCALE).'%');
    }
}
