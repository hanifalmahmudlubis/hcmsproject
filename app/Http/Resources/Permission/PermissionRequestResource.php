<?php

declare(strict_types=1);

namespace App\Http\Resources\Permission;

use App\Domain\Permission\Models\PermissionRequest;
use App\Http\Resources\Approval\ApprovalSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PermissionRequest */
class PermissionRequestResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'employee' => ['id' => $this->employee->public_id, 'name' => $this->employee->full_name],
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'date' => $this->date->toDateString(),
            'start_time' => substr((string) $this->start_time, 0, 5),
            'end_time' => substr((string) $this->end_time, 0, 5),
            'destination' => $this->destination,
            'reason' => $this->reason,
            'status' => $this->status->value,
            'approval' => $this->approvalRequest ? new ApprovalSummaryResource($this->approvalRequest) : null,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
