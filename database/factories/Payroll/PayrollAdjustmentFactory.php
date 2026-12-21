<?php

namespace Database\Factories\Payroll;

use App\Domain\Employee\Models\Employee;
use App\Domain\Payroll\Models\PayrollAdjustment;
use App\Domain\Payroll\Models\PayrollComponent;
use App\Domain\Payroll\Models\PayrollPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PayrollAdjustment> */
class PayrollAdjustmentFactory extends Factory
{
    protected $model = PayrollAdjustment::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'target_period_id' => PayrollPeriod::factory(),
            'component_id' => PayrollComponent::factory(),
            'amount' => 0,
            'reason' => fake()->sentence(),
            'created_by' => User::factory(),
        ];
    }
}
