<?php

namespace Database\Factories\Training;

use App\Domain\Training\Models\Training;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Training> */
class TrainingFactory extends Factory
{
    protected $model = Training::class;

    public function definition(): array
    {
        return [
            'title' => 'Pelatihan '.fake('id_ID')->words(2, true),
            'provider' => null,
            'type' => 'INTERNAL',
            'start_date' => now()->addMonth()->toDateString(),
            'end_date' => now()->addMonth()->addDays(2)->toDateString(),
            'quota' => 20,
            'cost' => 0,
        ];
    }
}
