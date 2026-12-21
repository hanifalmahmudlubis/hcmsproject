<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Calculators;

use App\Support\Money;

/** §4.1 BASIC = gaji_pokok × hari_aktif / hari_kerja_periode. */
final class BasicSalary implements ComponentCalculator
{
    public function __invoke(PayrollCalculation $calc): void
    {
        $calc->add('BASIC', self::prorate($calc, (int) $calc->input['basic_salary']), $calc->input['workdays']['active'].'/'.$calc->input['workdays']['period']);
    }

    public static function prorate(PayrollCalculation $calc, int $amount): int
    {
        ['active' => $active, 'period' => $period] = $calc->input['workdays'];
        if ($period <= 0 || $active >= $period) {
            return $period <= 0 ? 0 : $amount;
        }

        return Money::mulDiv($amount, $active, $period);
    }
}
