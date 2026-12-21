<?php

namespace Database\Factories\Approval;

use App\Domain\Approval\Enums\ApproverType;
use App\Domain\Approval\Models\ApprovalFlow;
use App\Domain\Approval\Models\ApprovalFlowStep;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ApprovalFlowStep> */
class ApprovalFlowStepFactory extends Factory
{
    protected $model = ApprovalFlowStep::class;

    public function definition(): array
    {
        return [
            'flow_id' => ApprovalFlow::factory(),
            'sequence' => 1,
            'name' => 'Atasan langsung',
            'approver_type' => ApproverType::DIRECT_SUPERIOR,
            'approver_value' => null,
            'condition' => null,
            'sla_hours' => null,
        ];
    }
}
