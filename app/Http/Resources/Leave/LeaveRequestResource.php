<?php

declare(strict_types=1);

namespace App\Http\Resources\Leave;

use App\Domain\Leave\Models\LeaveRequest;
use App\Http\Resources\Approval\ApprovalSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LeaveRequest */
class LeaveRequestResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'employee' => ['id' => $this->employee->public_id, 'name' => $this->employee->full_name],
            'leave_type' => ['id' => $this->leaveType->public_id, 'code' => $this->leaveType->code, 'name' => $this->leaveType->name],
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'days' => $this->days,
            'status' => $this->status->value,
            'reason' => $this->reason,
            'has_attachment' => $this->attachment_path !== null, // path file tidak diekspos
            'approval' => $this->approvalRequest ? new ApprovalSummaryResource($this->approvalRequest) : null,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
