<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Payroll\Models\PayrollRun;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function integrationWith(array $abilities): User
{
    $user = userWithRole('integration');
    test()->withToken($user->createToken('t', $abilities)->plainTextToken); // token nyata, bukan mock actingAs

    return $user;
}

it('lets an employees.read token read employees but nothing else', function () {
    $e = Employee::factory()->create();
    integrationWith(['employees.read']);

    $this->getJson('/api/v1/employees')->assertOk()->assertJsonFragment(['id' => $e->public_id]);
    $this->getJson('/api/v1/employees/'.$e->public_id)->assertOk();

    // di luar ability
    $this->getJson('/api/v1/attendance/summary?month=2026-03')->assertForbidden();
    $this->getJson('/api/v1/payroll/runs/'.PayrollRun::factory()->create()->public_id)->assertForbidden();
    // tanpa deklarasi ability (default-deny)
    $this->getJson('/api/v1/me')->assertForbidden()->assertJsonPath('error.code', 'TOKEN_ABILITY_DENIED');
    $this->getJson('/api/v1/holidays')->assertForbidden();
    $this->getJson('/api/v1/employees/'.$e->public_id.'/salaries')->assertForbidden();
});

it('never allows writes with an integration token, even with all abilities', function () {
    $e = Employee::factory()->create();
    integrationWith(['employees.read', 'attendance.read', 'leave.read', 'payroll.read']);

    $this->postJson('/api/v1/employees', ['full_name' => 'X'])->assertForbidden();
    $this->patchJson('/api/v1/employees/'.$e->public_id, ['full_name' => 'X'])->assertForbidden();
    $this->postJson('/api/v1/attendance/check-in', [])->assertForbidden();
    $this->postJson('/api/v1/payroll/runs', [])->assertForbidden();
    $this->postJson('/api/v1/holidays', [])->assertForbidden();
    expect($e->refresh()->full_name)->not->toBe('X');
});

it('lets payroll.read token read payroll runs and attendance.read read summary', function () {
    $run = PayrollRun::factory()->create();
    integrationWith(['payroll.read', 'attendance.read']);

    $this->getJson('/api/v1/payroll/runs/'.$run->public_id)->assertOk();
    $this->getJson('/api/v1/payroll/runs/'.$run->public_id.'/items')->assertOk();
    $this->getJson('/api/v1/attendance/summary?month=2026-03')->assertOk();
    $this->getJson('/api/v1/employees')->assertForbidden();
});

it('does not affect normal user tokens (*)', function () {
    Sanctum::actingAs(userWithRole('hr_admin'));
    $this->getJson('/api/v1/employees')->assertOk();
    $this->getJson('/api/v1/me')->assertOk();
});
