<?php

use App\Domain\Performance\Models\KpiItem;
use Laravel\Sanctum\Sanctum;

it('shows own performance pages to any employee', function (string $uri) {
    $this->actingAs(userWithRole())->get($uri)->assertOk();
})->with(['/performance/reviews', '/performance/reviews/abc']);

dataset('performance pages', [
    ['/performance/team', 'manager'],
    ['/performance/periods', 'hr_admin'],
]);

it('shows performance admin pages to the right role', function (string $uri, string $role) {
    $this->actingAs(userWithRole($role))->get($uri)->assertOk();
})->with('performance pages');

it('forbids performance admin pages for a plain employee', function (string $uri) {
    $this->actingAs(userWithRole())->get($uri)->assertForbidden();
})->with('performance pages');

dataset('performance api', [
    ['get', '/performance/periods', 'hr_admin'],
    ['post', '/performance/periods', 'hr_admin'],
    ['post', '/performance/reviews', 'hr_admin'],
    ['post', '/performance/reviews/abc/manager-assess', 'manager'],
    ['post', '/performance/reviews/abc/finalize', 'hr_admin'],
]);

it('returns 501 for authorized performance api stubs', function (string $method, string $uri, string $role) {
    Sanctum::actingAs(userWithRole($role));
    $this->json($method, '/api/v1'.$uri)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with('performance api');

it('forbids performance api stubs without permission', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole());
    $this->json($method, '/api/v1'.$uri)->assertForbidden();
})->with('performance api');

it('returns 501 for own performance api stubs', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole());
    $this->json($method, '/api/v1'.$uri)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with([['get', '/performance/reviews'], ['post', '/performance/reviews/abc/self-assess']]);

it('creates performance models via factories', function () {
    expect(KpiItem::factory()->create()->review->period->exists)->toBeTrue();
});
