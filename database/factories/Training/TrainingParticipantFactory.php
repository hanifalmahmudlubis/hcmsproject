<?php

namespace Database\Factories\Training;

use App\Domain\Employee\Models\Employee;
use App\Domain\Training\Models\Training;
use App\Domain\Training\Models\TrainingParticipant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrainingParticipant> */
class TrainingParticipantFactory extends Factory
{
    protected $model = TrainingParticipant::class;

    public function definition(): array
    {
        return [
            'training_id' => Training::factory(),
            'employee_id' => Employee::factory(),
            'status' => 'PENDING',
        ];
    }
}
