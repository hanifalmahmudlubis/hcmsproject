<?php

namespace Database\Factories\Payroll;

use App\Domain\Payroll\Models\PayrollPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PayrollPeriod> */
class PayrollPeriodFactory extends Factory
{
    protected $model = PayrollPeriod::class;

    public function definition(): array
    {
        return [
            'year' => fake()->unique()->numberBetween(2000, 2999),
            'month' => 1,
            'start_date' => '2027-01-01',
            'end_date' => '2027-01-31',
            'cutoff_start' => '2026-12-21',
            'cutoff_end' => '2027-01-20',
        ];
    }
}
