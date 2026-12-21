<?php

namespace Database\Factories\Overtime;

use App\Domain\Employee\Models\Employee;
use App\Domain\Overtime\Models\OvertimeRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OvertimeRequest> */
class OvertimeRequestFactory extends Factory
{
    protected $model = OvertimeRequest::class;

    public function definition(): array
    {
        $date = now()->addDays(fake()->numberBetween(1, 30))->format('Y-m-d');

        return [
            'employee_id' => Employee::factory(),
            'date' => $date,
            'planned_start' => $date.' 09:30:00+00', // 16:30 WIB
            'planned_end' => $date.' 11:30:00+00',
            'reason' => 'Penyelesaian pekerjaan',
            'is_holiday' => false,
            'status' => 'PENDING',
        ];
    }
}
