<?php

namespace Database\Factories\Attendance;

use App\Domain\Attendance\Models\Attendance;
use App\Domain\Employee\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Attendance> */
class AttendanceFactory extends Factory
{
    protected $model = Attendance::class;

    public function definition(): array
    {
        $date = fake()->unique()->dateTimeBetween('-60 days', '-1 day')->format('Y-m-d');

        return [
            'employee_id' => Employee::factory(),
            'date' => $date,
            'check_in_at' => $date.' 00:30:00+00', // 07:30 WIB
            'check_out_at' => $date.' 09:30:00+00',
            'check_in_lat' => -6.9,
            'check_in_lng' => 107.6,
            'check_in_accuracy' => 15,
            'check_in_distance_m' => 40,
            'location_status' => 'INSIDE_AREA',
            'status' => 'HADIR',
            'source' => 'WEB',
        ];
    }
}
