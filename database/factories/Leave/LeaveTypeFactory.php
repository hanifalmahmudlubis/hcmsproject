<?php

namespace Database\Factories\Leave;

use App\Domain\Leave\Models\LeaveType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LeaveType> */
class LeaveTypeFactory extends Factory
{
    protected $model = LeaveType::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('LT_????')),
            'name' => 'Cuti '.fake()->word(),
            'annual_quota' => 12,
            'deducts_balance' => true,
            'is_paid' => true,
        ];
    }
}
