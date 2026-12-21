<?php

use App\Models\User;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->admin = userWithRole('super_admin');
});

it('lists users with roles, status and linked employee; hides service accounts', function () {
    $hr = userWithRole('hr_admin');
    User::factory()->create(['name' => 'Integrasi: ERP'])->assignRole('integration');

    $this->actingAs($this->admin)->get(route('settings.users.index'))
        ->assertOk()->assertSee($hr->name)->assertSee('hr_admin')->assertDontSee('Integrasi: ERP');
    $this->get(route('settings.users.index', ['q' => $hr->email]))->assertSee($hr->name)->assertDontSee($this->admin->email);
});

it('changes roles, keeps employee role, and audits the change', function () {
    $user = userWithRole();

    $this->actingAs($this->admin)->get(route('settings.users.edit', $user))->assertOk();
    $this->put(route('settings.users.roles.update', $user), ['roles' => ['hr_admin', 'manager']])->assertRedirect(route('settings.users.edit', $user));

    expect($user->fresh()->getRoleNames()->sort()->values()->all())->toBe(['employee', 'hr_admin', 'manager']);
    $log = Activity::query()->where('event', 'user.roles_changed')->sole();
    expect($log->properties['before'])->toBe(['employee'])->and($log->causer->is($this->admin))->toBeTrue();
});

it('rejects unknown or service roles (validation)', function () {
    $user = userWithRole();

    $this->actingAs($this->admin)->put(route('settings.users.roles.update', $user), ['roles' => ['integration']])->assertSessionHasErrors('roles.0');
    $this->put(route('settings.users.roles.update', $user), ['roles' => ['god']])->assertSessionHasErrors('roles.0');
});

it('refuses to remove the last active super admin, including oneself', function () {
    $this->actingAs($this->admin)->put(route('settings.users.roles.update', $this->admin), ['roles' => ['hr_admin']])->assertSessionHasErrors('roles');

    expect($this->admin->fresh()->hasRole('super_admin'))->toBeTrue();

    // Ubah role diri sendiri selalu ditolak; super_admin lain boleh mencabutnya.
    $other = userWithRole('super_admin');
    $this->put(route('settings.users.roles.update', $this->admin), ['roles' => []])->assertSessionHasErrors('roles');
    $this->actingAs($other)->put(route('settings.users.roles.update', $this->admin), ['roles' => []])->assertSessionHasNoErrors();
    expect($this->admin->fresh()->hasRole('super_admin'))->toBeFalse()->and($other->fresh()->hasRole('super_admin'))->toBeTrue();
});

it('deactivates a user: revokes tokens and blocks login; reactivates', function () {
    $user = userWithRole('hr_admin');
    $user->update(['password' => 'rahasia-123']);
    $user->createToken('hp');

    $this->actingAs($this->admin)->patch(route('settings.users.status.update', $user), ['is_active' => 0])->assertRedirect();

    expect($user->fresh()->is_active)->toBeFalse()->and($user->tokens()->count())->toBe(0)
        ->and(Activity::query()->where('event', 'user.deactivated')->exists())->toBeTrue();
    $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'rahasia-123'])->assertStatus(422);

    $this->patch(route('settings.users.status.update', $user), ['is_active' => 1]);
    expect($user->fresh()->is_active)->toBeTrue();
});

it('refuses self deactivation and deactivating the last super admin', function () {
    $this->actingAs($this->admin)->patch(route('settings.users.status.update', $this->admin), ['is_active' => 0])->assertSessionHasErrors('is_active');
    expect($this->admin->fresh()->is_active)->toBeTrue();

    $other = userWithRole('super_admin');
    $this->actingAs($other)->patch(route('settings.users.status.update', $this->admin), ['is_active' => 0])->assertSessionHasNoErrors();
    expect($this->admin->fresh()->is_active)->toBeFalse();
});

it('validates status input', function () {
    $this->actingAs($this->admin)->patch(route('settings.users.status.update', userWithRole()), ['is_active' => 'ya'])->assertSessionHasErrors('is_active');
});

it('forbids user management without system.configure and 404s service accounts', function () {
    $this->actingAs(userWithRole('hr_admin'))->get(route('settings.users.index'))->assertForbidden();
    $this->put(route('settings.users.roles.update', $this->admin), ['roles' => []])->assertForbidden();

    $service = User::factory()->create()->assignRole('integration');
    $this->actingAs($this->admin)->get(route('settings.users.edit', $service))->assertNotFound();
});
