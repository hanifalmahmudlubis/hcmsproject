<?php

namespace Database\Factories\Employee;

use App\Domain\Employee\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Employee> — data sintetis saja */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'employee_number' => (string) fake()->unique()->numberBetween(10000000, 99999999),
            'full_name' => fake('id_ID')->name(),
            'birth_place' => fake('id_ID')->city(),
            'birth_date' => fake()->dateTimeBetween('-55 years', '-20 years')->format('Y-m-d'),
            'gender' => fake()->randomElement(['M', 'F']),
            'ptkp_status' => 'TK/0',
            'employment_type' => 'PERMANENT',
            'join_date' => fake()->dateTimeBetween('-15 years', '-1 year')->format('Y-m-d'),
            'status' => 'ACTIVE',
        ];
    }

    public function withUser(?User $user = null): static
    {
        return $this->state(fn (array $attrs) => [
            'user_id' => $user?->id ?? User::factory()->state(['name' => $attrs['full_name']]),
        ]);
    }
}
