<?php

namespace Database\Factories\Attendance;

use App\Domain\Attendance\Models\AttendanceCorrection;
use App\Domain\Employee\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AttendanceCorrection> */
class AttendanceCorrectionFactory extends Factory
{
    protected $model = AttendanceCorrection::class;

    public function definition(): array
    {
        $date = fake()->dateTimeBetween('-30 days', '-1 day')->format('Y-m-d');

        return [
            'employee_id' => Employee::factory(),
            'date' => $date,
            'requested_in' => $date.' 00:30:00+00',
            'requested_out' => $date.' 09:30:00+00',
            'reason' => 'Lupa absen',
            'status' => 'PENDING',
        ];
    }
}
