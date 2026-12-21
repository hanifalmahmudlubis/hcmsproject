<?php

use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Domain\BusinessTrip\Models\BusinessTripCost;
use App\Domain\Employee\Models\Employee;
use Laravel\Sanctum\Sanctum;

it('opens business trip pages for any employee', function (string $url) {
    $this->actingAs(userWithRole())->get($url)->assertOk();
})->with(['/business-trips', '/business-trips/create', '/business-trips/abc', '/business-trips/abc/realization']);

it('returns 501 for business trip api stubs', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole());

    $this->json($method, "/api/v1$uri")->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with([
    ['GET', '/business-trips'],
    ['POST', '/business-trips'],
    ['GET', '/business-trips/abc'],
    ['PATCH', '/business-trips/abc'],
    ['POST', '/business-trips/abc/submit'],
    ['POST', '/business-trips/abc/realization'],
]);

it('creates business trip models from factories', function () {
    $cost = BusinessTripCost::factory()->create();
    $cost->businessTrip->participants()->attach(Employee::factory()->create());

    expect(BusinessTrip::first()->participants)->toHaveCount(1);
});
