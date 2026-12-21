<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

/**
 * Buat user dengan role (role & permission di-seed bila belum ada).
 */
function userWithRole(string ...$roles): User
{
    if (Role::query()->doesntExist()) {
        (new RolePermissionSeeder)->run();
    }

    return User::factory()->create()->assignRole(['employee', ...$roles]);
}
