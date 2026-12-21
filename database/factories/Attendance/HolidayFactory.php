<?php

namespace Database\Factories\Attendance;

use App\Domain\Attendance\Models\Holiday;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Holiday> — tanggal sintetis, bukan kalender libur resmi */
class HolidayFactory extends Factory
{
    protected $model = Holiday::class;

    public function definition(): array
    {
        return [
            'date' => fake()->unique()->dateTimeBetween('now', '+1 year')->format('Y-m-d'),
            'name' => 'Libur '.fake()->words(2, true),
            'type' => 'COMPANY',
        ];
    }
}
