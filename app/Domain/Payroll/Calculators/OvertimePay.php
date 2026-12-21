<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Calculators;

use App\Support\Money;

/**
 * §4.5 OT = Σ menit_segmen × multiplier × upah_sebulan / (pembagi × 60), per hari lembur.
 * Menit aktual dibulatkan ke bawah per `rounding_minutes`. Jabatan tidak eligible → 0.
 */
final class OvertimePay implements ComponentCalculator
{
    public function __invoke(PayrollCalculation $calc): void
    {
        if (! ($calc->input['position']['overtime_eligible'] ?? false) || $calc->input['overtime'] === []) {
            return;
        }
        $setting = $calc->setting('overtime');
        $round = max(1, (int) $setting['rounding_minutes']);

        $units = 0; // Σ menit × multiplier (skala Money)
        $minutesPaid = 0;
        foreach ($calc->input['overtime'] as $day) {
            $minutes = intdiv((int) $day['minutes'], $round) * $round;
            $minutesPaid += $minutes;
            foreach ($calc->input['overtime_rules'][$day['day_type']] ?? [] as [$from, $to, $multiplier]) {
                $inSegment = max(0, min($minutes, $to * 60) - ($from - 1) * 60);
                $units += $inSegment * Money::scale($multiplier);
            }
        }
        if ($units > 0) {
            $amount = Money::mulDiv($calc->fixedWage(), $units, (int) $setting['hourly_divisor'] * 60 * Money::SCALE);
            $calc->add('OT', $amount, number_format($minutesPaid / 60, 2, '.', ''), 'jam');
        }
    }
}
