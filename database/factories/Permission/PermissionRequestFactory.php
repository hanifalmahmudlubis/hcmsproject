<?php

namespace Database\Factories\Permission;

use App\Domain\Employee\Models\Employee;
use App\Domain\Permission\Models\PermissionRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PermissionRequest> */
class PermissionRequestFactory extends Factory
{
    protected $model = PermissionRequest::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'type' => 'PERSONAL',
            'date' => now()->addDays(fake()->numberBetween(1, 30))->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'reason' => 'Keperluan pribadi',
            'status' => 'PENDING',
        ];
    }
}
