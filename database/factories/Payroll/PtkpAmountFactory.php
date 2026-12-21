<?php

namespace Database\Factories\Payroll;

use App\Domain\Employee\Enums\PtkpStatus;
use App\Domain\Payroll\Models\PtkpAmount;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PtkpAmount> */
class PtkpAmountFactory extends Factory
{
    protected $model = PtkpAmount::class;

    public function definition(): array
    {
        return [
            'status' => PtkpStatus::cases()[0],
            'amount' => 0,
            'effective_from' => '2027-01-01',
        ];
    }
}
