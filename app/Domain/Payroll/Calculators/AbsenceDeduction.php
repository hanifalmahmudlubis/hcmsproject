<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Calculators;

use App\Support\Money;

/** §4.8 ABSENCE = upah_tetap / hari_kerja_periode × jumlah_alpha. */
final class AbsenceDeduction implements ComponentCalculator
{
    public function __invoke(PayrollCalculation $calc): void
    {
        $alpha = (int) $calc->input['alpha_days'];
        $workdays = (int) $calc->input['workdays']['period'];
        if ($alpha > 0 && $workdays > 0) {
            $calc->add('ABSENCE', Money::mulDiv($calc->fixedWage(), $alpha, $workdays), $alpha, 'hari alpha');
        }
    }
}
