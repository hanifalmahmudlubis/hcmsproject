<?php

declare(strict_types=1);

namespace App\Http\Resources\Attendance;

use App\Domain\Attendance\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Waktu dikirim ISO 8601 dengan offset timezone lokasi kerja (docs/08 §1). Foto TIDAK pernah berupa URL publik.
 *
 * @mixin Attendance
 */
class AttendanceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $tz = $this->displayTimezone();

        return [
            'id' => $this->public_id,
            'date' => $this->date->toDateString(),
            'check_in_at' => $this->check_in_at?->setTimezone($tz)->toIso8601String(),
            'check_out_at' => $this->check_out_at?->setTimezone($tz)->toIso8601String(),
            'location_status' => $this->location_status?->value,
            'distance_m' => $this->check_in_distance_m,
            'check_out_distance_m' => $this->check_out_distance_m,
            'status' => $this->status?->value,
            'late_minutes' => $this->late_minutes,
            'early_leave_minutes' => $this->early_leave_minutes,
            'work_location' => $this->workLocation?->name,
            'has_check_in_photo' => $this->check_in_photo_path !== null,
            'has_check_out_photo' => $this->check_out_photo_path !== null,
        ];
    }
}
