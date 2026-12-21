<?php

namespace Database\Factories\Approval;

use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Domain\Approval\Models\ApprovalFlow;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ApprovalFlow> */
class ApprovalFlowFactory extends Factory
{
    protected $model = ApprovalFlow::class;

    public function definition(): array
    {
        // Tidak aktif secara default agar tidak bentrok dengan unique "satu flow aktif per jenis".
        return [
            'request_type' => fake()->randomElement(ApprovalRequestType::cases()),
            'name' => 'Alur '.fake()->words(2, true),
            'is_active' => false,
            'escalation_enabled' => true,
        ];
    }
}
