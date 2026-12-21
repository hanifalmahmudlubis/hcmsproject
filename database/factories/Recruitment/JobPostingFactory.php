<?php

namespace Database\Factories\Recruitment;

use App\Domain\Recruitment\Models\JobPosting;
use App\Domain\Recruitment\Models\JobRequisition;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<JobPosting> */
class JobPostingFactory extends Factory
{
    protected $model = JobPosting::class;

    public function definition(): array
    {
        return [
            'requisition_id' => JobRequisition::factory(),
            'title' => 'Staf '.fake()->jobTitle(),
            'description' => fake('id_ID')->paragraph(),
            'is_public' => false,
            'open_date' => now()->toDateString(),
            'close_date' => now()->addMonth()->toDateString(),
        ];
    }
}
