<?php

namespace Database\Factories\BusinessTrip;

use App\Domain\BusinessTrip\Enums\BusinessTripStatus;
use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Domain\Employee\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BusinessTrip> */
class BusinessTripFactory extends Factory
{
    protected $model = BusinessTrip::class;

    public function definition(): array
    {
        return [
            'requester_id' => Employee::factory(),
            'destination' => fake()->city(),
            'is_overseas' => false,
            'purpose' => fake()->sentence(),
            'depart_date' => '2027-02-01',
            'return_date' => '2027-02-03',
            'total_budget' => 3_000_000,
            'advance_amount' => 0,
            'realized_amount' => null,
            'status' => BusinessTripStatus::DRAFT,
        ];
    }
}
