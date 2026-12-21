<?php

use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Domain\BusinessTrip\Models\BusinessTripCost;
use App\Domain\Employee\Models\Employee;

it('creates business trip models from factories', function () {
    $cost = BusinessTripCost::factory()->create();
    $cost->businessTrip->participants()->attach(Employee::factory()->create());

    expect(BusinessTrip::first()->participants)->toHaveCount(1);
});
