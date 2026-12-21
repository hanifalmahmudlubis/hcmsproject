<?php

use App\Support\CompanySettings;
use Spatie\Activitylog\Models\Activity;

$valid = ['name' => 'PT Uji Coba', 'short_name' => 'UJI', 'address' => 'Jl. Contoh 1', 'npwp' => '01.234.567.8-901.000', 'primary_color' => '1E4FA3'];

it('shows and updates the company identity (audited)', function () use ($valid) {
    $admin = userWithRole('super_admin');

    $this->actingAs($admin)->get(route('settings.company'))->assertOk()->assertSee(config('hcms.company.name'));
    $this->put(route('settings.company.update'), $valid)->assertRedirect(route('settings.company'));

    expect(app(CompanySettings::class)->get('name'))->toBe('PT Uji Coba')
        ->and(Activity::query()->where('event', 'company.updated')->sole()->causer->is($admin))->toBeTrue();
    $this->get(route('dashboard'))->assertSee('UJI');
});

it('validates company identity', function () use ($valid) {
    $this->actingAs(userWithRole('super_admin'))
        ->put(route('settings.company.update'), [...$valid, 'name' => '', 'primary_color' => '#zzz', 'npwp' => 'abc'])
        ->assertSessionHasErrors(['name', 'primary_color', 'npwp']);
});

it('forbids company settings without system.configure', function () use ($valid) {
    $this->actingAs(userWithRole('hr_admin'))->get(route('settings.company'))->assertForbidden();
    $this->put(route('settings.company.update'), $valid)->assertForbidden();
});
