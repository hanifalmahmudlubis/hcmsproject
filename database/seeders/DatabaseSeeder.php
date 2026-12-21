<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seeder master per modul ditambahkan bertahap (docs/17). class_exists agar urutan tahap tidak saling menunggu.
        $this->call(array_values(array_filter([
            RolePermissionSeeder::class,
            LeaveTypeSeeder::class,
            PayrollComponentSeeder::class,
            PayrollSettingSeeder::class,
            ApprovalFlowSeeder::class,
            DemoUserSeeder::class,
            DemoOrganizationSeeder::class,
            DemoActivitySeeder::class,
        ], 'class_exists')));
    }
}
