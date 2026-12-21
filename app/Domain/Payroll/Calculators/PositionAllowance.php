<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Calculators;

/** T_JAB: tarif per level BOD jabatan struktural (setting allowance.position_by_bod_level), diprorata seperti BASIC. */
final class PositionAllowance implements ComponentCalculator
{
    public function __invoke(PayrollCalculation $calc): void
    {
        $full = self::fullAmount($calc);
        if ($full > 0) {
            $calc->add('T_JAB', BasicSalary::prorate($calc, $full));
        }
    }

    public static function fullAmount(PayrollCalculation $calc): int
    {
        $position = $calc->input['position'];
        if (! $position || ! $position['is_structural'] || $position['bod_level'] === null) {
            return 0;
        }

        return (int) ($calc->setting('allowance')['position_by_bod_level'][(string) $position['bod_level']] ?? 0);
    }
}
