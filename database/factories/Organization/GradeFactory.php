<?php

namespace Database\Factories\Organization;

use App\Domain\Organization\Models\Grade;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Grade> */
class GradeFactory extends Factory
{
    protected $model = Grade::class;

    public function definition(): array
    {
        return [
            'code' => 'G'.fake()->unique()->numberBetween(1, 99999),
            'name' => 'Grade '.fake()->numberBetween(1, 20),
            'tukin_base_amount' => fake()->numberBetween(10, 100) * 100_000,
        ];
    }
}
