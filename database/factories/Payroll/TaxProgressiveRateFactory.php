<?php

namespace Database\Factories\Payroll;

use App\Domain\Payroll\Models\TaxProgressiveRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TaxProgressiveRate> */
class TaxProgressiveRateFactory extends Factory
{
    protected $model = TaxProgressiveRate::class;

    public function definition(): array
    {
        return [
            'min_pkp' => 0,
            'max_pkp' => null,
            'rate' => '0.0000',
            'effective_from' => '2027-01-01',
        ];
    }
}
