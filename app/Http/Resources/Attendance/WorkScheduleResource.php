<?php

declare(strict_types=1);

namespace App\Http\Resources\Attendance;

use App\Domain\Attendance\Models\WorkSchedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WorkSchedule */
class WorkScheduleResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'work_days' => array_map('intval', $this->work_days),
            'start_time' => substr((string) $this->start_time, 0, 5),
            'end_time' => substr((string) $this->end_time, 0, 5),
            'late_tolerance_min' => $this->late_tolerance_min,
            'is_night_shift' => $this->end_time <= $this->start_time,
        ];
    }
}
