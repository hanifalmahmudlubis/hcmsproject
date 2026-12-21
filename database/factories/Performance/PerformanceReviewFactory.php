<?php

namespace Database\Factories\Performance;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Enums\PerformanceReviewStatus;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Models\PerformanceReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PerformanceReview> */
class PerformanceReviewFactory extends Factory
{
    protected $model = PerformanceReview::class;

    public function definition(): array
    {
        return [
            'period_id' => PerformancePeriod::factory(),
            'employee_id' => Employee::factory(),
            'status' => PerformanceReviewStatus::TARGET_SETTING,
        ];
    }
}
