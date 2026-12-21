<?php

use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Models\AttendanceCorrection;
use App\Domain\Attendance\Models\Holiday;
use App\Domain\Attendance\Models\WorkLocation;
use App\Domain\Attendance\Policies\AttendancePolicy;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;

dataset('attendance own pages', ['/attendance/check-in', '/attendance', '/attendance-corrections', '/attendance-corrections/create']);

dataset('attendance guarded pages', [
    ['/attendance/summary', 'manager'],
    ['/work-locations', 'hr_admin'],
    ['/work-schedules', 'hr_admin'],
    ['/holidays', 'hr_admin'],
]);

it('opens own attendance pages for any employee', function (string $url) {
    $this->actingAs(userWithRole())->get($url)->assertOk();
})->with('attendance own pages');

it('opens guarded attendance pages for an authorized role', function (string $url, string $role) {
    $this->actingAs(userWithRole($role))->get($url)->assertOk();
})->with('attendance guarded pages');

it('forbids guarded attendance pages for a plain employee', function (string $url) {
    $this->actingAs(userWithRole())->get($url)->assertForbidden();
})->with('attendance guarded pages');

dataset('attendance own endpoints', [
    ['post', '/api/v1/attendance/check-in'],
    ['post', '/api/v1/attendance/check-out'],
    ['get', '/api/v1/attendance/today'],
    ['get', '/api/v1/attendance'],
    ['post', '/api/v1/attendance-corrections'],
    ['get', '/api/v1/holidays'],
]);

dataset('attendance guarded endpoints', [
    ['get', '/api/v1/attendance/summary', 'manager'],
    ['post', '/api/v1/holidays', 'hr_admin'],
    ['get', '/api/v1/work-locations', 'hr_admin'],
    ['post', '/api/v1/work-locations', 'hr_admin'],
    ['patch', '/api/v1/work-locations/x', 'hr_admin'],
    ['get', '/api/v1/work-schedules', 'hr_admin'],
    ['post', '/api/v1/work-schedules', 'hr_admin'],
    ['patch', '/api/v1/work-schedules/x', 'hr_admin'],
]);

it('returns 501 for own attendance API to any employee', function (string $method, string $url) {
    Sanctum::actingAs(userWithRole());

    $this->json($method, $url)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with('attendance own endpoints');

it('returns 501 for guarded attendance API to an authorized role', function (string $method, string $url, string $role) {
    Sanctum::actingAs(userWithRole($role));

    $this->json($method, $url)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with('attendance guarded endpoints');

it('forbids guarded attendance API for a plain employee', function (string $method, string $url) {
    Sanctum::actingAs(userWithRole());

    $this->json($method, $url)->assertForbidden();
})->with('attendance guarded endpoints');

it('creates attendance models from factories', function () {
    expect(Holiday::factory()->create()->exists)->toBeTrue()
        ->and(WorkLocation::factory()->create()->exists)->toBeTrue()
        ->and(Attendance::factory()->create()->exists)->toBeTrue()
        ->and(AttendanceCorrection::factory()->create()->exists)->toBeTrue();
});

it('discovers attendance policies', function () {
    expect(Gate::getPolicyFor(Attendance::class))->toBeInstanceOf(AttendancePolicy::class);
});
