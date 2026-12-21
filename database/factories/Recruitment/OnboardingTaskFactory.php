<?php

namespace Database\Factories\Recruitment;

use App\Domain\Employee\Models\Employee;
use App\Domain\Recruitment\Models\OnboardingTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OnboardingTask> */
class OnboardingTaskFactory extends Factory
{
    protected $model = OnboardingTask::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'title' => fake('id_ID')->sentence(3),
            'due_date' => now()->addWeek()->toDateString(),
        ];
    }
}
