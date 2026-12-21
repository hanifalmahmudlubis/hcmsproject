<?php

namespace Database\Factories\Approval;

use App\Domain\Approval\Enums\ApprovalStatus;
use App\Domain\Approval\Models\ApprovalFlow;
use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Domain\Employee\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ApprovalRequest> */
class ApprovalRequestFactory extends Factory
{
    protected $model = ApprovalRequest::class;

    public function definition(): array
    {
        return [
            'approvable_type' => BusinessTrip::class,
            'approvable_id' => BusinessTrip::factory(),
            'flow_id' => ApprovalFlow::factory(),
            'requester_id' => Employee::factory(),
            'status' => ApprovalStatus::PENDING,
            'current_step_sequence' => 1,
            'submitted_at' => now(),
        ];
    }
}
