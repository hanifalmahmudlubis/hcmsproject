<?php

use App\Domain\Document\Models\Document;
use Laravel\Sanctum\Sanctum;

// Kerangka Tahap 1 (Document): halaman stub & endpoint 501 + otorisasi.
dataset('document guarded pages', [
    'employees.documents.index' => ['employees.documents.index', ['employee' => '00000000-0000-0000-0000-000000000000']],
]);

it('opens guarded document pages for hr_admin', function (string $name, array $params) {
    $this->actingAs(userWithRole('hr_admin'))->get(route($name, $params))->assertOk()->assertSee('Dalam pengembangan');
})->with('document guarded pages');

it('forbids guarded document pages for a plain employee', function (string $name, array $params) {
    $this->actingAs(userWithRole())->get(route($name, $params))->assertForbidden();
})->with('document guarded pages');

dataset('document employee pages', [
    'documents.mine' => ['documents.mine', []],
]);

it('opens document self-service pages for any employee', function (string $name, array $params) {
    $this->actingAs(userWithRole())->get(route($name, $params))->assertOk()->assertSee('Dalam pengembangan');
})->with('document employee pages');

dataset('document guarded endpoints', [
    'POST /employees/X/documents' => ['post', '/employees/00000000-0000-0000-0000-000000000000/documents'],
    'DELETE /documents/X' => ['delete', '/documents/00000000-0000-0000-0000-000000000000'],
]);

it('returns 501 on guarded document endpoints for hr_admin', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole('hr_admin'));

    $this->json($method, '/api/v1'.$uri)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with('document guarded endpoints');

it('forbids guarded document endpoints for a plain employee', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole());

    $this->json($method, '/api/v1'.$uri)->assertForbidden();
})->with('document guarded endpoints');

dataset('document employee endpoints', [
    'GET /employees/X/documents' => ['get', '/employees/00000000-0000-0000-0000-000000000000/documents'],
    'GET /documents/X/download' => ['get', '/documents/00000000-0000-0000-0000-000000000000/download'],
]);

it('returns 501 on document self-service endpoints for any employee', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole());

    $this->json($method, '/api/v1'.$uri)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with('document employee endpoints');

it('creates document models from factories', function () {
    expect(Document::factory()->create()->exists)->toBeTrue();
});
