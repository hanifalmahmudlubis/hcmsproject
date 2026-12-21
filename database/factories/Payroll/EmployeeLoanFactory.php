<?php

namespace Database\Factories\Payroll;

use App\Domain\Employee\Models\Employee;
use App\Domain\Payroll\Models\EmployeeLoan;
use App\Domain\Payroll\Models\PayrollPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EmployeeLoan> */
class EmployeeLoanFactory extends Factory
{
    protected $model = EmployeeLoan::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'principal' => 1_200_000,
            'installment' => 100_000,
            'remaining' => 1_200_000,
            'start_period_id' => PayrollPeriod::factory(),
        ];
    }
}
