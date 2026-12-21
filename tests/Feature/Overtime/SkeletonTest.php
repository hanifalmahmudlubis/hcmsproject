<?php

use App\Domain\Overtime\Models\OvertimeRequest;
use App\Domain\Overtime\Policies\OvertimeRequestPolicy;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;

it('opens own overtime pages for any employee', function (string $url) {
    $this->actingAs(userWithRole())->get($url)->assertOk();
})->with(['/overtime-requests', '/overtime-requests/create', '/overtime-requests/x']);

it('returns 501 for overtime API to any employee', function (string $method, string $url) {
    Sanctum::actingAs(userWithRole());

    $this->json($method, $url)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with([
    ['get', '/api/v1/overtime-requests'],
    ['post', '/api/v1/overtime-requests'],
    ['get', '/api/v1/overtime-requests/x'],
    ['post', '/api/v1/overtime-requests/x/cancel'],
]);

it('creates overtime requests from the factory', function () {
    expect(OvertimeRequest::factory()->create()->exists)->toBeTrue();
});

it('discovers the overtime request policy', function () {
    expect(Gate::getPolicyFor(OvertimeRequest::class))->toBeInstanceOf(OvertimeRequestPolicy::class);
});
