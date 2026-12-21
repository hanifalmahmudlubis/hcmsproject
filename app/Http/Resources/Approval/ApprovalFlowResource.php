<?php

declare(strict_types=1);

namespace App\Http\Resources\Approval;

use App\Domain\Approval\Enums\ApproverType;
use App\Domain\Approval\Models\ApprovalFlow;
use App\Domain\Approval\Models\ApprovalFlowStep;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Untuk step USER, approver_value dikeluarkan sebagai public_id user (bukan id integer).
 * Peta id → public_id dari ApprovalQueries::userPublicIds().
 *
 * @mixin ApprovalFlow
 */
class ApprovalFlowResource extends JsonResource
{
    /** @param array<int, string> $userPublicIds */
    public function __construct(ApprovalFlow $flow, private readonly array $userPublicIds = [])
    {
        parent::__construct($flow);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'request_type' => $this->request_type->value,
            'name' => $this->name,
            'is_active' => $this->is_active,
            'steps' => $this->steps->map(fn (ApprovalFlowStep $s) => [
                'sequence' => $s->sequence,
                'name' => $s->name,
                'approver_type' => $s->approver_type->value,
                'approver_value' => $s->approver_type === ApproverType::USER
                    ? ($this->userPublicIds[(int) $s->approver_value] ?? null) : $s->approver_value,
                'condition' => $s->condition,
                'sla_hours' => $s->sla_hours,
            ])->values(),
        ];
    }
}
