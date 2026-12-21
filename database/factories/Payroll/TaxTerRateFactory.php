<?php

namespace Database\Factories\Payroll;

use App\Domain\Payroll\Enums\TaxTerCategory;
use App\Domain\Payroll\Models\TaxTerRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TaxTerRate> */
class TaxTerRateFactory extends Factory
{
    protected $model = TaxTerRate::class;

    public function definition(): array
    {
        return [
            'category' => TaxTerCategory::A,
            'min_income' => 0,
            'max_income' => null,
            'rate' => '0.0000',
            'effective_from' => '2027-01-01',
        ];
    }
}
