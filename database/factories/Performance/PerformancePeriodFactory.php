<?php

namespace Database\Factories\Performance;

use App\Domain\Performance\Enums\PerformancePeriodStatus;
use App\Domain\Performance\Models\PerformancePeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PerformancePeriod> */
class PerformancePeriodFactory extends Factory
{
    protected $model = PerformancePeriod::class;

    public function definition(): array
    {
        return [
            'name' => 'Periode '.fake()->unique()->numberBetween(1, 99999),
            'start_date' => '2027-01-01',
            'end_date' => '2027-06-30',
            'status' => PerformancePeriodStatus::DRAFT,
        ];
    }
}
