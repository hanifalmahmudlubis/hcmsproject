<?php

namespace Database\Factories\Employee;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\FamilyMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FamilyMember> */
class FamilyMemberFactory extends Factory
{
    protected $model = FamilyMember::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'relation' => 'CHILD',
            'name' => fake('id_ID')->firstName(),
            'birth_date' => fake()->dateTimeBetween('-20 years', '-1 year')->format('Y-m-d'),
            'is_dependent' => true,
        ];
    }
}
