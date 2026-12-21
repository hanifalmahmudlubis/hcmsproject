<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Calculators;

use App\Support\Money;

/**
 * THR (FR-PAY-10): masa kerja ≥ 12 bln → 1× upah tetap (basic + T_JAB penuh); 1–<12 bln → proporsional bulan penuh/12; <1 bln → 0.
 * TODO(verify): Permenaker 6/2016 (THR = 1 bulan upah; proporsional masa kerja ≥ 1 bulan) — definisi "upah" & pembulatan bulan (floor).
 */
final class ThrAllowance implements ComponentCalculator
{
    public function __invoke(PayrollCalculation $calc): void
    {
        $months = (int) ($calc->input['thr']['months'] ?? 0);
        $amount = match (true) {
            $months >= 12 => $calc->fixedWage(),
            $months >= 1 => Money::mulDiv($calc->fixedWage(), $months, 12),
            default => 0,
        };
        if ($amount > 0) {
            $calc->add('THR', $amount, $months.' bln');
        }
    }
}
