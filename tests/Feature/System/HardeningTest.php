<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Policies\PayrollItemPolicy;
use App\Domain\System\Actions\UpdateUserAccess;
use Database\Seeders\PayrollComponentSeeder;
use Database\Seeders\PayrollSettingSeeder;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;

it('kills "remember me" sessions of a deactivated user', function () {
    $victim = userWithRole();
    $victim->forceFill(['password' => bcrypt('Secret12345')])->save();
    $this->post('/login', ['email' => $victim->email, 'password' => 'Secret12345', 'remember' => '1'])->assertRedirect();
    $old = $victim->fresh()->remember_token;

    app(UpdateUserAccess::class)->setActive($victim, false, userWithRole('super_admin'));
    Auth::forgetGuards();
    $this->flushSession();

    $this->withCookie(Auth::guard('web')->getRecallerName(), $victim->id.'|'.$old.'|'.$victim->password)
        ->get('/dashboard')->assertRedirect(route('login'));
});

it('logs out an inactive user that still has a live session', function () {
    $user = userWithRole();
    $user->forceFill(['is_active' => false])->save();

    $this->actingAs($user)->get('/dashboard')->assertRedirect(route('login'));
    expect(Auth::check())->toBeFalse();
});

it('sends security headers', function () {
    $this->get('/login')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('refuses role changes on yourself and officer+approver on one user', function () {
    $admin = userWithRole('super_admin');
    $this->actingAs($admin)->put(route('settings.users.roles.update', $admin), ['roles' => ['super_admin', 'payroll_approver']])
        ->assertSessionHasErrors('roles');
    expect($admin->fresh()->hasRole('payroll_approver'))->toBeFalse();

    $other = userWithRole();
    $this->put(route('settings.users.roles.update', $other), ['roles' => ['payroll_officer', 'payroll_approver']])->assertSessionHasErrors('roles');
});

it('stops HR from editing their own salary and bank account', function () {
    $hr = userWithRole('hr_admin');
    $emp = Employee::factory()->create(['user_id' => $hr->id]);
    Sanctum::actingAs($hr);

    $this->postJson("/api/v1/employees/{$emp->public_id}/salaries", ['basic_salary' => 99_000_000, 'effective_from' => '2026-01-01'])->assertForbidden();
    $this->patchJson("/api/v1/employees/{$emp->public_id}", ['bank_account' => '999999999'])->assertForbidden();
    $this->getJson("/api/v1/employees/{$emp->public_id}")->assertOk(); // masih bisa melihat profil sendiri
});

it('refuses payroll adjustments and loans for yourself', function () {
    $this->seed([PayrollComponentSeeder::class, PayrollSettingSeeder::class]);
    $officer = userWithRole('payroll_officer');
    $emp = Employee::factory()->create(['user_id' => $officer->id]);
    Sanctum::actingAs($officer);
    $pid = $this->postJson('/api/v1/payroll/periods', ['year' => 2026, 'month' => 1])->assertCreated()->json('data.id');

    $this->postJson('/api/v1/payroll/adjustments', ['employee_id' => $emp->public_id, 'target_period_id' => $pid,
        'component' => 'ADJ', 'amount' => 50_000_000, 'reason' => 'x'])->assertForbidden()->assertJsonPath('error.code', 'PAYROLL_SELF_ENTRY');
    $this->postJson('/api/v1/payroll/loans', ['employee_id' => $emp->public_id, 'principal' => 1_000_000,
        'installment' => 100_000, 'start_period_id' => $pid])->assertForbidden();
});

it('shows BOD payslips only to payroll approvers', function () {
    $item = new PayrollItem(['calculation_snapshot' => ['input' => ['position' => ['bod_level' => 1]]]]);
    $policy = new PayrollItemPolicy;

    expect(PayrollItemPolicy::isBod($item))->toBeTrue()
        ->and($policy->view(userWithRole('payroll_approver'), $item))->toBeTrue();
    $item->setRelation('employee', Employee::factory()->make(['user_id' => null]));
    expect($policy->view(userWithRole('payroll_officer'), $item))->toBeFalse();
});
