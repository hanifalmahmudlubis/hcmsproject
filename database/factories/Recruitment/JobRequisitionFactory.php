<?php

namespace Database\Factories\Recruitment;

use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Recruitment\Models\JobRequisition;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<JobRequisition> */
class JobRequisitionFactory extends Factory
{
    protected $model = JobRequisition::class;

    public function definition(): array
    {
        return [
            'org_unit_id' => OrgUnit::factory(),
            'quantity' => fake()->numberBetween(1, 5),
            'reason' => fake('id_ID')->sentence(),
            'status' => 'DRAFT',
        ];
    }
}
