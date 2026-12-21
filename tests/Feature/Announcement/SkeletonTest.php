<?php

use App\Domain\Announcement\Models\Announcement;
use App\Domain\Announcement\Models\AnnouncementRead;
use Laravel\Sanctum\Sanctum;

// Kerangka Tahap 1 (Announcement): halaman stub & endpoint 501 + otorisasi.
dataset('announcement guarded pages', [
    'announcements.manage' => ['announcements.manage', []],
    'announcements.create' => ['announcements.create', []],
]);

it('opens guarded announcement pages for hr_admin', function (string $name, array $params) {
    $this->actingAs(userWithRole('hr_admin'))->get(route($name, $params))->assertOk()->assertSee('Dalam pengembangan');
})->with('announcement guarded pages');

it('forbids guarded announcement pages for a plain employee', function (string $name, array $params) {
    $this->actingAs(userWithRole())->get(route($name, $params))->assertForbidden();
})->with('announcement guarded pages');

dataset('announcement employee pages', [
    'announcements.index' => ['announcements.index', []],
    'announcements.show' => ['announcements.show', ['announcement' => '00000000-0000-0000-0000-000000000000']],
]);

it('opens announcement self-service pages for any employee', function (string $name, array $params) {
    $this->actingAs(userWithRole())->get(route($name, $params))->assertOk()->assertSee('Dalam pengembangan');
})->with('announcement employee pages');

dataset('announcement guarded endpoints', [
    'POST /announcements' => ['post', '/announcements'],
    'PATCH /announcements/X' => ['patch', '/announcements/00000000-0000-0000-0000-000000000000'],
]);

it('returns 501 on guarded announcement endpoints for hr_admin', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole('hr_admin'));

    $this->json($method, '/api/v1'.$uri)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with('announcement guarded endpoints');

it('forbids guarded announcement endpoints for a plain employee', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole());

    $this->json($method, '/api/v1'.$uri)->assertForbidden();
})->with('announcement guarded endpoints');

dataset('announcement employee endpoints', [
    'GET /announcements' => ['get', '/announcements'],
    'POST /announcements/X/read' => ['post', '/announcements/00000000-0000-0000-0000-000000000000/read'],
]);

it('returns 501 on announcement self-service endpoints for any employee', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole());

    $this->json($method, '/api/v1'.$uri)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with('announcement employee endpoints');

it('creates announcement models from factories', function () {
    expect(Announcement::factory()->create()->exists)->toBeTrue();
    expect(AnnouncementRead::factory()->create()->exists)->toBeTrue();
});
