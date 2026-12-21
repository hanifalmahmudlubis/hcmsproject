<?php

namespace Database\Factories\Recruitment;

use App\Domain\Recruitment\Models\Candidate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Candidate> */
class CandidateFactory extends Factory
{
    protected $model = Candidate::class;

    public function definition(): array
    {
        return [
            'name' => fake('id_ID')->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake('id_ID')->phoneNumber(),
            'consent_at' => now(),
            'retention_until' => now()->addYear()->toDateString(),
        ];
    }
}
