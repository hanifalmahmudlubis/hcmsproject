<?php

declare(strict_types=1);

namespace App\Http\Resources\Attendance;

use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Models\AttendanceCorrection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AttendanceCorrection */
class AttendanceCorrectionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $tz = Attendance::timezoneFor($this->employee);

        return [
            'id' => $this->public_id,
            'date' => $this->date->toDateString(),
            'requested_in' => $this->requested_in?->setTimezone($tz)->toIso8601String(),
            'requested_out' => $this->requested_out?->setTimezone($tz)->toIso8601String(),
            'reason' => $this->reason,
            'status' => $this->status->value,
            'approval_request_id' => $this->approvalRequest?->public_id,
        ];
    }
}
