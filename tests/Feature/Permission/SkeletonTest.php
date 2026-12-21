<?php

use App\Domain\Permission\Models\PermissionRequest;
use App\Domain\Permission\Policies\PermissionRequestPolicy;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;

it('opens own permission pages for any employee', function (string $url) {
    $this->actingAs(userWithRole())->get($url)->assertOk();
})->with(['/permission-requests', '/permission-requests/create', '/permission-requests/x']);

it('returns 501 for permission API to any employee', function (string $method, string $url) {
    Sanctum::actingAs(userWithRole());

    $this->json($method, $url)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with([
    ['get', '/api/v1/permission-requests'],
    ['post', '/api/v1/permission-requests'],
    ['get', '/api/v1/permission-requests/x'],
    ['post', '/api/v1/permission-requests/x/cancel'],
]);

it('creates permission requests from the factory', function () {
    expect(PermissionRequest::factory()->create()->exists)->toBeTrue();
});

it('discovers the permission request policy', function () {
    expect(Gate::getPolicyFor(PermissionRequest::class))->toBeInstanceOf(PermissionRequestPolicy::class);
});
