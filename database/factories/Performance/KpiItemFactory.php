<?php

namespace Database\Factories\Performance;

use App\Domain\Performance\Enums\KpiPolarity;
use App\Domain\Performance\Models\KpiItem;
use App\Domain\Performance\Models\PerformanceReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<KpiItem> */
class KpiItemFactory extends Factory
{
    protected $model = KpiItem::class;

    public function definition(): array
    {
        return [
            'review_id' => PerformanceReview::factory(),
            'name' => fake()->words(3, true),
            'weight' => '100.0000',
            'target' => '100.00',
            'unit' => '%',
            'polarity' => KpiPolarity::HIGHER_BETTER,
        ];
    }
}
