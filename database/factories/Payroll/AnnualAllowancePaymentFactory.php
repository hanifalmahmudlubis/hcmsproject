<?php

namespace Database\Factories\Payroll;

use App\Domain\Employee\Models\Employee;
use App\Domain\Payroll\Models\AnnualAllowancePayment;
use App\Domain\Payroll\Models\PayrollComponent;
use App\Domain\Payroll\Models\PayrollItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AnnualAllowancePayment> */
class AnnualAllowancePaymentFactory extends Factory
{
    protected $model = AnnualAllowancePayment::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'year' => 2027,
            'component_id' => PayrollComponent::factory(),
            'payroll_item_id' => PayrollItem::factory(),
        ];
    }
}
