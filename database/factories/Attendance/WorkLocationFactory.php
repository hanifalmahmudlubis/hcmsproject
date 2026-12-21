<?php

namespace Database\Factories\Attendance;

use App\Domain\Attendance\Models\WorkLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkLocation> */
class WorkLocationFactory extends Factory
{
    protected $model = WorkLocation::class;

    public function definition(): array
    {
        return [
            'name' => 'Kantor '.fake()->city(),
            'latitude' => -6.9 + fake()->randomFloat(4, -0.05, 0.05),
            'longitude' => 107.6 + fake()->randomFloat(4, -0.05, 0.05),
            'radius_m' => 150,
            'timezone' => 'Asia/Jakarta',
        ];
    }
}
