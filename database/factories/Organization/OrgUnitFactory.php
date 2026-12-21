<?php

namespace Database\Factories\Organization;

use App\Domain\Organization\Models\OrgUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OrgUnit> */
class OrgUnitFactory extends Factory
{
    protected $model = OrgUnit::class;

    public function definition(): array
    {
        return [
            'code' => 'U'.fake()->unique()->numberBetween(1, 999999),
            'name' => 'Unit '.fake()->words(2, true),
            'level_name' => 'Departemen',
            'effective_from' => '2020-01-01',
        ];
    }
}
