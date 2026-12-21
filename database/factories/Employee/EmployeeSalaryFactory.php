<?php

namespace Database\Factories\Employee;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeSalary;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EmployeeSalary> */
class EmployeeSalaryFactory extends Factory
{
    protected $model = EmployeeSalary::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'basic_salary' => fake()->numberBetween(50, 300) * 100_000,
            'effective_from' => '2020-01-01',
        ];
    }
}
