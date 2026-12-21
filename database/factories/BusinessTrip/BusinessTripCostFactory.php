<?php

namespace Database\Factories\BusinessTrip;

use App\Domain\BusinessTrip\Enums\BusinessTripCostCategory;
use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Domain\BusinessTrip\Models\BusinessTripCost;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BusinessTripCost> */
class BusinessTripCostFactory extends Factory
{
    protected $model = BusinessTripCost::class;

    public function definition(): array
    {
        return [
            'business_trip_id' => BusinessTrip::factory(),
            'category' => BusinessTripCostCategory::TRANSPORT,
            'planned_amount' => 1_000_000,
            'actual_amount' => null,
            'receipt_path' => null,
        ];
    }
}
