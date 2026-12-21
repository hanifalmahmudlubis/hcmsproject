<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Calculators;

/** Satu komponen payroll (docs/05 §4). Murni: hanya membaca $calc->input/lines, tidak menyentuh DB. */
interface ComponentCalculator
{
    public function __invoke(PayrollCalculation $calc): void;
}
