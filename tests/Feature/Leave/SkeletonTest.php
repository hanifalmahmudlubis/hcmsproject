<?php

use App\Domain\Leave\Models\LeaveBalance;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Leave\Models\LeaveType;
use App\Domain\Leave\Policies\LeaveRequestPolicy;
use Database\Seeders\LeaveTypeSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;

dataset('leave own pages', ['/leave-requests', '/leave-requests/create', '/leave-requests/x', '/leave-balances']);

dataset('leave guarded pages', [
    ['/leave-calendar', 'manager'],
    ['/leave-types', 'hr_admin'],
]);

it('opens own leave pages for any employee', function (string $url) {
    $this->actingAs(userWithRole())->get($url)->assertOk();
})->with('leave own pages');

it('opens guarded leave pages for an authorized role', function (string $url, string $role) {
    $this->actingAs(userWithRole($role))->get($url)->assertOk();
})->with('leave guarded pages');

it('forbids guarded leave pages for a plain employee', function (string $url) {
    $this->actingAs(userWithRole())->get($url)->assertForbidden();
})->with('leave guarded pages');

it('returns 501 for leave API to any employee', function (string $method, string $url) {
    Sanctum::actingAs(userWithRole());

    $this->json($method, $url)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with([
    ['get', '/api/v1/leave-types'],
    ['get', '/api/v1/leave-balances'],
    ['get', '/api/v1/leave-requests'],
    ['post', '/api/v1/leave-requests'],
    ['get', '/api/v1/leave-requests/x'],
    ['post', '/api/v1/leave-requests/x/cancel'],
]);

it('creates leave models from factories', function () {
    expect(LeaveBalance::factory()->create()->exists)->toBeTrue()
        ->and(LeaveRequest::factory()->create()->exists)->toBeTrue();
});

it('rejects a balance whose usage exceeds entitlement', function () {
    LeaveBalance::factory()->create(['entitled' => 2, 'used' => 2, 'reserved' => 1]);
})->throws(QueryException::class);

it('seeds leave types idempotently', function () {
    (new LeaveTypeSeeder)->run();
    (new LeaveTypeSeeder)->run();

    expect(LeaveType::count())->toBe(8)
        ->and(LeaveType::firstWhere('code', 'ANNUAL')->annual_quota)->toBe(12);
});

it('discovers leave policies', function () {
    expect(Gate::getPolicyFor(LeaveRequest::class))->toBeInstanceOf(LeaveRequestPolicy::class);
});
