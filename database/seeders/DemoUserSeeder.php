<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Support\Rbac;
use Illuminate\Database\Seeder;

/**
 * User demo satu per role — HANYA untuk local/staging (data sintetis).
 */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        foreach (array_keys(Rbac::roles()) as $role) {
            if ($role === 'integration') {
                continue;
            }

            $user = User::query()->firstOrCreate(
                ['email' => str_replace('_', '.', $role).'@demo.test'],
                ['name' => 'Demo '.str($role)->replace('_', ' ')->title(), 'password' => 'password123'],
            );
            $user->syncRoles(array_values(array_unique(['employee', $role])));
        }
    }
}
