<?php

namespace Database\Factories\Leave;

use App\Domain\Employee\Models\Employee;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Leave\Models\LeaveType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LeaveRequest> */
class LeaveRequestFactory extends Factory
{
    protected $model = LeaveRequest::class;

    public function definition(): array
    {
        $start = now()->addDays(fake()->numberBetween(7, 60))->startOfDay();

        return [
            'employee_id' => Employee::factory(),
            'leave_type_id' => LeaveType::factory(),
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $start->copy()->addDays(2)->format('Y-m-d'),
            'days' => 3,
            'reason' => 'Acara keluarga',
            'status' => 'PENDING',
        ];
    }
}
