<?php

namespace Database\Factories\Payroll;

use App\Domain\Payroll\Enums\PayrollComponentKind;
use App\Domain\Payroll\Models\PayrollComponent;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PayrollComponent> */
class PayrollComponentFactory extends Factory
{
    protected $model = PayrollComponent::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('CMP_####')),
            'name' => fake()->words(2, true),
            'kind' => PayrollComponentKind::EARNING,
            'is_taxable' => true,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
