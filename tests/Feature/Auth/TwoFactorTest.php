<?php

use App\Domain\Employee\Actions\SaveEmployee;
use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Models\Employee;
use App\Domain\System\Actions\TwoFactorAuth;
use App\Domain\System\Support\Totp;
use App\Support\Exceptions\DomainError;
use Database\Seeders\ApprovalFlowSeeder;

beforeEach(fn () => config(['hcms.security.enforce_two_factor' => true]));

function enrolled(string ...$roles): array
{
    $user = userWithRole(...$roles);
    $tf = app(TwoFactorAuth::class);
    $secret = $tf->beginSetup($user);
    $tf->confirm($user, Totp::code($secret, Totp::step()));

    return [$user->refresh(), $secret];
}

it('web: user wajib 2FA belum enrol diarahkan ke setup', function () {
    $user = userWithRole('hr_admin');
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
    $this->get('/dashboard')->assertRedirect(route('two-factor.setup'));
    $this->get(route('two-factor.setup'))->assertOk()->assertSee('otpauth://');
});

it('web: setup → konfirmasi → recovery code; salah ditolak', function () {
    $user = userWithRole('hr_admin');
    $this->actingAs($user)->get(route('two-factor.setup'))->assertOk();
    $this->post(route('two-factor.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
    $secret = $user->refresh()->two_factor_secret;
    $this->post(route('two-factor.confirm'), ['code' => Totp::code($secret, Totp::step())])->assertOk()->assertSee('-');
    expect($user->refresh()->two_factor_confirmed_at)->not->toBeNull()
        ->and($user->two_factor_recovery_codes)->toHaveCount(8);
    $this->get('/dashboard')->assertOk();
});

it('web: login enrol → challenge; belum login penuh sebelum lolos', function () {
    [$user, $secret] = enrolled('hr_admin');
    $user->forceFill(['two_factor_last_step' => null])->save();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));
    $this->assertGuest();
    $this->post(route('two-factor.verify'), ['code' => '123456'])->assertSessionHasErrors('code');
    $this->assertGuest();
    $this->post(route('two-factor.verify'), ['code' => Totp::code($secret, Totp::step())])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
});

it('web: recovery code sekali pakai', function () {
    [$user] = enrolled('hr_admin');
    $code = 'abcde-fghij';
    $user->forceFill(['two_factor_recovery_codes' => [hash('sha256', $code)]])->save();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->post(route('two-factor.verify'), ['recovery_code' => $code])->assertRedirect('/dashboard');
    expect($user->refresh()->two_factor_recovery_codes)->toBe([]);
    auth()->logout();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->post(route('two-factor.verify'), ['recovery_code' => $code])->assertSessionHasErrors('code');
});

it('web: challenge di-throttle 5/menit', function () {
    [$user] = enrolled('hr_admin');
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    foreach (range(1, 5) as $_) {
        $this->post(route('two-factor.verify'), ['code' => '111111']);
    }
    $this->post(route('two-factor.verify'), ['code' => '111111'])->assertStatus(429);
});

it('profil: user tidak wajib bisa nonaktifkan; wajib tidak', function () {
    [$emp] = enrolled('employee');
    $this->actingAs($emp)->delete(route('two-factor.destroy'), ['password' => 'password'])->assertRedirect(route('profile.show'));
    expect($emp->refresh()->two_factor_confirmed_at)->toBeNull();

    [$hr] = enrolled('hr_admin');
    $this->actingAs($hr)->delete(route('two-factor.destroy'), ['password' => 'password'])->assertForbidden();
    expect($hr->refresh()->two_factor_confirmed_at)->not->toBeNull();
});

it('super_admin reset 2FA user lain (audit), bukan diri sendiri; hr_admin 403', function () {
    [$admin] = enrolled('super_admin');
    [$other] = enrolled('hr_admin');
    $this->actingAs($admin)->post(route('settings.users.two-factor.reset', $other))->assertRedirect();
    expect($other->refresh()->two_factor_confirmed_at)->toBeNull();
    $this->assertDatabaseHas('activity_log', ['event' => 'two_factor.reset']);
    $this->post(route('settings.users.two-factor.reset', $admin))->assertSessionHasErrors('two_factor');
    expect($admin->refresh()->two_factor_confirmed_at)->not->toBeNull();
    $this->actingAs(userWithRole('manager'))->post(route('settings.users.two-factor.reset', $other))->assertForbidden();
});

it('API: kode wajib, salah, benar; setup required', function () {
    [$user, $secret] = enrolled('hr_admin');
    $user->forceFill(['two_factor_last_step' => null])->save();
    $cred = ['email' => $user->email, 'password' => 'password'];
    $this->postJson('/api/v1/auth/login', $cred)->assertStatus(422)->assertJsonPath('error.code', 'TWO_FACTOR_REQUIRED');
    $this->postJson('/api/v1/auth/login', $cred + ['code' => '000000'])->assertStatus(422)->assertJsonPath('error.code', 'TWO_FACTOR_INVALID');
    $this->postJson('/api/v1/auth/login', $cred + ['code' => Totp::code($secret, Totp::step())])->assertOk()->assertJsonStructure(['data' => ['token']]);

    $fresh = userWithRole('payroll_officer');
    $this->postJson('/api/v1/auth/login', ['email' => $fresh->email, 'password' => 'password'])
        ->assertStatus(403)->assertJsonPath('error.code', 'TWO_FACTOR_SETUP_REQUIRED');
    $emp = userWithRole();
    $this->postJson('/api/v1/auth/login', ['email' => $emp->email, 'password' => 'password'])->assertOk();
});

it('kode TOTP yang sama tidak bisa dipakai ulang dalam step yang sama', function () {
    [$user, $secret] = enrolled('hr_admin'); // confirm memakai step ini
    $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password', 'code' => Totp::code($secret, Totp::step())])
        ->assertStatus(422)->assertJsonPath('error.code', 'TWO_FACTOR_INVALID');
});

it('lockout per email 20/jam walau IP berganti', function () {
    $email = 'x@example.test';
    foreach (range(1, 20) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.$i"])->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'salah'])->assertStatus(422);
    }
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'salah'])->assertStatus(429);
});

it('karyawan TERMINATED/INACTIVE menonaktifkan user terkait', function (EmployeeStatus $status) {
    $hr = userWithRole('super_admin');
    $user = userWithRole();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    app(SaveEmployee::class)->handle(['status' => $status->value], $hr, $employee);
    expect($user->refresh()->is_active)->toBeFalse();
})->with([EmployeeStatus::TERMINATED, EmployeeStatus::INACTIVE]);

it('approver_type ROLE menolak employee & integration', function () {
    $admin = userWithRole('super_admin');
    $this->seed(ApprovalFlowSeeder::class);
    foreach (['employee', 'integration'] as $role) {
        $this->actingAs($admin)->putJson('/api/v1/approval-flows/LEAVE', ['steps' => [
            ['sequence' => 1, 'name' => 'S', 'approver_type' => 'ROLE', 'approver_value' => $role],
        ]])->assertStatus(422);
    }
});

it('super admin terakhir tidak bisa dinonaktifkan lewat status karyawan (rollback)', function () {
    $admin = userWithRole('super_admin');
    $other = userWithRole('hr_admin');
    $employee = Employee::factory()->create(['user_id' => $admin->id]);
    expect(fn () => app(SaveEmployee::class)->handle(['status' => 'TERMINATED'], $other, $employee))
        ->toThrow(DomainError::class);
    expect($employee->refresh()->status)->toBe(EmployeeStatus::ACTIVE);
});
