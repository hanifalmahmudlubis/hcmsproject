<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Employee\Models\EmployeeSalary;
use App\Domain\Employee\Models\FamilyMember;
use App\Domain\Organization\Models\Grade;
use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Organization\Models\Position;
use Laravel\Sanctum\Sanctum;

dataset('pages', [
    ['/employees', 'hr_admin'],
    ['/employees/create', 'hr_admin'],
    ['/employees/import', 'hr_admin'],
    ['/employees/x', 'hr_admin'],
    ['/employees/x/edit', 'hr_admin'],
    ['/employees/x/family', 'hr_admin'],
    ['/org-units', 'manager'],
    ['/positions', 'hr_admin'],
    ['/org-chart', 'manager'],
    ['/team', 'manager'],
]);

it('opens the stub page for an authorized role', function (string $url, string $role) {
    $this->actingAs(userWithRole($role))->get($url)->assertOk();
})->with('pages');

it('forbids the page for a plain employee', function (string $url) {
    $this->actingAs(userWithRole())->get($url)->assertForbidden();
})->with('pages');

dataset('endpoints', [
    ['get', '/api/v1/employees', 'manager'],
    ['post', '/api/v1/employees', 'hr_admin'],
    ['post', '/api/v1/employees/import', 'hr_admin'],
    ['get', '/api/v1/employees/x', 'manager'],
    ['patch', '/api/v1/employees/x', 'hr_admin'],
    ['get', '/api/v1/employees/x/family', 'hr_admin'],
    ['post', '/api/v1/employees/x/family', 'hr_admin'],
    ['patch', '/api/v1/employees/x/family/y', 'hr_admin'],
    ['post', '/api/v1/employees/x/assignments', 'hr_admin'],
    ['get', '/api/v1/org-units', 'manager'],
    ['post', '/api/v1/org-units', 'hr_admin'],
    ['patch', '/api/v1/org-units/x', 'hr_admin'],
    ['get', '/api/v1/positions', 'hr_admin'],
    ['post', '/api/v1/positions', 'hr_admin'],
    ['patch', '/api/v1/positions/x', 'hr_admin'],
]);

it('returns 501 for an authorized API caller', function (string $method, string $url, string $role) {
    Sanctum::actingAs(userWithRole($role));

    $this->json($method, $url)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with('endpoints');

it('forbids the API for a plain employee', function (string $method, string $url) {
    Sanctum::actingAs(userWithRole());

    $this->json($method, $url)->assertForbidden();
})->with('endpoints');

it('lets any user call the supervisor resolver stub', function () {
    Sanctum::actingAs(userWithRole());

    $this->getJson('/api/v1/employees/x/supervisor')->assertStatus(501);
});

it('applies policies: permission checks and own-record view', function () {
    $employee = Employee::factory()->create();
    $plain = userWithRole();

    expect($plain->can('viewAny', Employee::class))->toBeFalse()
        ->and($plain->can('view', $employee))->toBeFalse()
        ->and($plain->can('create', OrgUnit::class))->toBeFalse()
        ->and(userWithRole('hr_admin')->can('update', $employee))->toBeTrue()
        ->and(userWithRole('manager')->can('viewAny', Position::class))->toBeTrue();

    $employee->update(['user_id' => $plain->id]);
    expect($plain->can('view', $employee->fresh()))->toBeTrue();
});

it('creates every model via its factory', function (string $model) {
    expect($model::factory()->create()->exists)->toBeTrue();
})->with([Employee::class, EmployeeAssignment::class, EmployeeSalary::class, FamilyMember::class, Grade::class, OrgUnit::class, Position::class]);
