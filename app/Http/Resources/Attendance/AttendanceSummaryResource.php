<?php

declare(strict_types=1);

namespace App\Http\Resources\Attendance;

use App\Domain\Attendance\Enums\AttendanceStatus;
use App\Domain\Employee\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rekap bulanan satu karyawan. `attendance_counts` di-set controller dari AttendanceQueries::statusCounts.
 *
 * @mixin Employee
 */
class AttendanceSummaryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $counts = $this->attendance_counts ?? [];

        return [
            'employee_id' => $this->public_id,
            'employee_number' => $this->employee_number,
            'full_name' => $this->full_name,
            'counts' => collect(AttendanceStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $counts[$s->value] ?? 0])->all(),
        ];
    }
}
