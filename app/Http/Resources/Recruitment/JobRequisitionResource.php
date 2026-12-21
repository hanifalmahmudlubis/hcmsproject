<?php

declare(strict_types=1);

namespace App\Http\Resources\Recruitment;

use App\Domain\Recruitment\Models\JobRequisition;
use App\Http\Resources\Approval\ApprovalSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin JobRequisition */
class JobRequisitionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'org_unit' => ['code' => $this->orgUnit->code, 'name' => $this->orgUnit->name],
            'position' => $this->position ? ['code' => $this->position->code, 'name' => $this->position->name] : null,
            'quantity' => $this->quantity,
            'reason' => $this->reason,
            'status' => $this->status->value,
            'requested_by' => $this->requestedBy?->name,
            'approval' => $this->approvalRequest ? new ApprovalSummaryResource($this->approvalRequest) : null,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
