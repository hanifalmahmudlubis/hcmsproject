<?php

namespace Database\Factories\Organization;

use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Organization\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Position> */
class PositionFactory extends Factory
{
    protected $model = Position::class;

    public function definition(): array
    {
        return [
            'org_unit_id' => OrgUnit::factory(),
            'code' => 'P'.fake()->unique()->numberBetween(1, 999999),
            'name' => 'Staf '.fake()->jobTitle(),
            'bod_level' => null,
            'is_structural' => false,
            'overtime_eligible' => true,
        ];
    }

    /** Jabatan struktural pada level BOD-n (0 = BOD). */
    public function structural(int $bodLevel): static
    {
        return $this->state(fn () => [
            'bod_level' => $bodLevel,
            'is_structural' => true,
            'overtime_eligible' => $bodLevel >= 4,
            'name' => ($bodLevel === 0 ? 'Direktur ' : 'Kepala ').fake()->word(),
        ]);
    }

    public function reportsTo(Position $parent): static
    {
        return $this->state(fn () => ['parent_position_id' => $parent->id, 'org_unit_id' => $parent->org_unit_id]);
    }
}
