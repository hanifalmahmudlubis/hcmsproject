<?php

namespace Database\Factories\Employee;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EmployeeAssignment> */
class EmployeeAssignmentFactory extends Factory
{
    protected $model = EmployeeAssignment::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'position_id' => Position::factory(),
            'type' => 'DEFINITIF',
            'is_primary' => true,
            'effective_from' => '2020-01-01',
        ];
    }
}
