<?php

namespace Database\Factories\Attendance;

use App\Domain\Attendance\Models\WorkSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkSchedule> */
class WorkScheduleFactory extends Factory
{
    protected $model = WorkSchedule::class;

    public function definition(): array
    {
        return [
            'name' => 'Reguler 5 hari',
            'work_days' => [1, 2, 3, 4, 5],
            'start_time' => '07:30:00',
            'end_time' => '16:30:00',
            'late_tolerance_min' => 10,
        ];
    }
}
