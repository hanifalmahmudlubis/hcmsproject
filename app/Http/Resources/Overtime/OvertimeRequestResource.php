<?php

declare(strict_types=1);

namespace App\Http\Resources\Overtime;

use App\Domain\Attendance\Models\Attendance;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Http\Resources\Approval\ApprovalSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OvertimeRequest */
class OvertimeRequestResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $tz = Attendance::timezoneFor($this->employee);

        return [
            'id' => $this->public_id,
            'employee' => ['id' => $this->employee->public_id, 'name' => $this->employee->full_name],
            'date' => $this->date->toDateString(),
            'planned_start' => $this->planned_start->setTimezone($tz)->toIso8601String(),
            'planned_end' => $this->planned_end->setTimezone($tz)->toIso8601String(),
            'planned_minutes' => (int) $this->planned_start->diffInMinutes($this->planned_end),
            'actual_minutes' => $this->actual_minutes,
            'is_holiday' => $this->is_holiday,
            'reason' => $this->reason,
            'status' => $this->status->value,
            'approval' => $this->approvalRequest ? new ApprovalSummaryResource($this->approvalRequest) : null,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
