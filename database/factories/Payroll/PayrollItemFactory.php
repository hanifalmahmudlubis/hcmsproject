<?php

namespace Database\Factories\Payroll;

use App\Domain\Employee\Models\Employee;
use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Models\PayrollRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PayrollItem> */
class PayrollItemFactory extends Factory
{
    protected $model = PayrollItem::class;

    public function definition(): array
    {
        return [
            'run_id' => PayrollRun::factory(),
            'employee_id' => Employee::factory(),
            'gross' => 0,
            'total_deduction' => 0,
            'take_home_pay' => 0,
            'pph21' => 0,
        ];
    }
}
