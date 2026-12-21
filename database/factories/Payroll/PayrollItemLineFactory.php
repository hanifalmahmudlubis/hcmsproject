<?php

namespace Database\Factories\Payroll;

use App\Domain\Payroll\Models\PayrollComponent;
use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Models\PayrollItemLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PayrollItemLine> */
class PayrollItemLineFactory extends Factory
{
    protected $model = PayrollItemLine::class;

    public function definition(): array
    {
        return [
            'payroll_item_id' => PayrollItem::factory(),
            'component_id' => PayrollComponent::factory(),
            'amount' => 0,
        ];
    }
}
