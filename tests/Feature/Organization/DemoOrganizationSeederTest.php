<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Organization\Models\Position;
use App\Domain\Organization\Services\SupervisorResolver;
use App\Models\User;
use Database\Seeders\DemoOrganizationSeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class, DemoOrganizationSeeder::class]);
    $this->resolver = app(SupervisorResolver::class);
});

it('seeds exactly 20 employees, all with accounts, across BOD to BOD-4', function () {
    expect(Employee::count())->toBe(20)
        ->and(Employee::whereNull('user_id')->count())->toBe(0)
        ->and(Position::whereNotNull('bod_level')->distinct()->pluck('bod_level')->map->value->sort()->values()->all())
        ->toBe([0, 1, 2, 3, 4]);
});

it('gives every non-top employee a superior one step up the chain', function () {
    $dirut = Position::where('code', 'P-DIR-UTAMA')->first();

    Employee::with('assignments')->get()->each(function (Employee $e) use ($dirut) {
        $pos = $this->resolver->primaryPosition($e);
        $boss = $this->resolver->atasanLangsung($e);
        if ($pos->is($dirut)) {
            expect($boss)->toBeNull();

            return;
        }
        expect($boss)->not->toBeNull();
        $bossPos = $this->resolver->primaryPosition($boss);
        // atasan selalu level lebih tinggi (angka lebih kecil) atau puncak
        expect($bossPos->bod_level->value)->toBeLessThanOrEqual($pos->bod_level?->value ?? 5);
    });
});

it('skips the vacant Asman position for the PROD section head', function () {
    $kasi = Position::where('code', 'P-SKS-PROD')->first()->assignments()->first()->employee;
    expect($this->resolver->primaryPosition($this->resolver->atasanLangsung($kasi))->code)->toBe('P-DEP-PROD');
});

it('links demo users to employees and is idempotent', function () {
    expect(User::where('email', 'manager@demo.test')->first()->employee)->not->toBeNull();
    $count = Employee::count();
    $this->seed(DemoOrganizationSeeder::class);
    expect(Employee::count())->toBe($count);
});
