<?php

use App\Support\CompanySettings;
use App\Support\Navigation;
use App\Support\Rbac;

it('keeps super admin away from payroll data (separation of duties)', function () {
    expect(Rbac::roles()['super_admin'])->not->toContain('payroll.view')
        ->and(userWithRole('super_admin')->can('payroll.view'))->toBeFalse();
});

it('only references permissions that exist', function () {
    foreach (Rbac::roles() as $role => $permissions) {
        expect(array_diff($permissions, Rbac::PERMISSIONS))->toBe([], "role $role");
    }
});

it('hides admin menus from a plain employee', function () {
    $labels = collect(app(Navigation::class)->forUser(userWithRole()))->pluck('label');

    expect($labels)->toContain('Beranda')
        ->not->toContain('Payroll')
        ->not->toContain('Pengaturan Sistem');
});

it('uses company settings over config defaults (white-label)', function () {
    $settings = app(CompanySettings::class);
    expect($settings->get('name'))->toBe(config('hcms.company.name'));

    $settings->set('name', 'PT Klien Baru');

    expect($settings->get('name'))->toBe('PT Klien Baru');
    $this->actingAs(userWithRole())->get('/dashboard')->assertSee('PT Klien Baru');
});
