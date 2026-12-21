<?php

use App\Domain\Training\Models\Certification;
use App\Domain\Training\Models\Training;
use App\Domain\Training\Models\TrainingParticipant;
use Laravel\Sanctum\Sanctum;

// Kerangka Tahap 1 (Training): halaman stub & endpoint 501 + otorisasi.
dataset('training guarded pages', [
    'trainings.manage' => ['trainings.manage', []],
    'trainings.create' => ['trainings.create', []],
]);

it('opens guarded training pages for hr_training', function (string $name, array $params) {
    $this->actingAs(userWithRole('hr_training'))->get(route($name, $params))->assertOk()->assertSee('Dalam pengembangan');
})->with('training guarded pages');

it('forbids guarded training pages for a plain employee', function (string $name, array $params) {
    $this->actingAs(userWithRole())->get(route($name, $params))->assertForbidden();
})->with('training guarded pages');

dataset('training employee pages', [
    'trainings.index' => ['trainings.index', []],
    'trainings.show' => ['trainings.show', ['training' => '00000000-0000-0000-0000-000000000000']],
    'training-enrollments.index' => ['training-enrollments.index', []],
    'certifications.index' => ['certifications.index', []],
]);

it('opens training self-service pages for any employee', function (string $name, array $params) {
    $this->actingAs(userWithRole())->get(route($name, $params))->assertOk()->assertSee('Dalam pengembangan');
})->with('training employee pages');

dataset('training guarded endpoints', [
    'POST /trainings' => ['post', '/trainings'],
    'PATCH /trainings/X' => ['patch', '/trainings/00000000-0000-0000-0000-000000000000'],
]);

it('returns 501 on guarded training endpoints for hr_training', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole('hr_training'));

    $this->json($method, '/api/v1'.$uri)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with('training guarded endpoints');

it('forbids guarded training endpoints for a plain employee', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole());

    $this->json($method, '/api/v1'.$uri)->assertForbidden();
})->with('training guarded endpoints');

dataset('training employee endpoints', [
    'GET /trainings' => ['get', '/trainings'],
    'GET /trainings/X' => ['get', '/trainings/00000000-0000-0000-0000-000000000000'],
    'POST /trainings/X/register' => ['post', '/trainings/00000000-0000-0000-0000-000000000000/register'],
    'GET /certifications' => ['get', '/certifications'],
    'POST /certifications' => ['post', '/certifications'],
]);

it('returns 501 on training self-service endpoints for any employee', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole());

    $this->json($method, '/api/v1'.$uri)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with('training employee endpoints');

it('creates training models from factories', function () {
    expect(Training::factory()->create()->exists)->toBeTrue();
    expect(TrainingParticipant::factory()->create()->exists)->toBeTrue();
    expect(Certification::factory()->create()->exists)->toBeTrue();
});
