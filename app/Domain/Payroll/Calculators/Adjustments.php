<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Calculators;

/** Adjustment koreksi untuk periode ini: amount bertanda ditambahkan ke baris komponennya. */
final class Adjustments implements ComponentCalculator
{
    public function __invoke(PayrollCalculation $calc): void
    {
        foreach ($calc->input['adjustments'] as $adj) {
            $calc->add($adj['component'], (int) $adj['amount'], null, 'adjustment');
        }
    }
}
