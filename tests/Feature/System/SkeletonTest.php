<?php

use Laravel\Sanctum\Sanctum;

// Kerangka Tahap 1 (System): halaman stub & endpoint 501 + otorisasi.
dataset('system guarded pages', [
    'settings.company' => ['settings.company', []],
    'settings.users.index' => ['settings.users.index', []],
    'settings.api-tokens.index' => ['settings.api-tokens.index', []],
    'settings.audit-logs.index' => ['settings.audit-logs.index', []],
]);

it('opens guarded system pages for super_admin', function (string $name, array $params) {
    $this->actingAs(userWithRole('super_admin'))->get(route($name, $params))->assertOk()->assertSee('Dalam pengembangan');
})->with('system guarded pages');

it('forbids guarded system pages for a plain employee', function (string $name, array $params) {
    $this->actingAs(userWithRole())->get(route($name, $params))->assertForbidden();
})->with('system guarded pages');

dataset('system guarded endpoints', [
    'POST /integration-tokens' => ['post', '/integration-tokens'],
    'GET /audit-logs' => ['get', '/audit-logs'],
]);

it('returns 501 on guarded system endpoints for super_admin', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole('super_admin'));

    $this->json($method, '/api/v1'.$uri)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with('system guarded endpoints');

it('forbids guarded system endpoints for a plain employee', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole());

    $this->json($method, '/api/v1'.$uri)->assertForbidden();
})->with('system guarded endpoints');
