<?php

namespace Database\Factories\Approval;

use App\Domain\Approval\Enums\ApprovalActionType;
use App\Domain\Approval\Models\ApprovalAction;
use App\Domain\Approval\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ApprovalAction> */
class ApprovalActionFactory extends Factory
{
    protected $model = ApprovalAction::class;

    public function definition(): array
    {
        return [
            'approval_request_id' => ApprovalRequest::factory(),
            'step_sequence' => 1,
            'actor_id' => User::factory(),
            'action' => ApprovalActionType::APPROVE,
            'note' => null,
        ];
    }
}
