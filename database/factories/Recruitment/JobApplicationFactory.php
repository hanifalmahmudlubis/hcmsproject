<?php

namespace Database\Factories\Recruitment;

use App\Domain\Recruitment\Models\Candidate;
use App\Domain\Recruitment\Models\JobApplication;
use App\Domain\Recruitment\Models\JobPosting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<JobApplication> */
class JobApplicationFactory extends Factory
{
    protected $model = JobApplication::class;

    public function definition(): array
    {
        return [
            'posting_id' => JobPosting::factory(),
            'candidate_id' => Candidate::factory(),
            'stage' => 'SCREENING',
            'status' => 'ACTIVE',
        ];
    }
}
