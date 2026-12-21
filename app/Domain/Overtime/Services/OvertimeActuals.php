<?php

declare(strict_types=1);

namespace App\Domain\Overtime\Services;

use App\Domain\Attendance\Models\Attendance;
use App\Domain\Overtime\Models\OvertimeRequest;

/**
 * FR-OT-03: jam lembur aktual = irisan rencana yang disetujui dengan absen (check-in..check-out), tidak melebihi rencana.
 * Dipanggil setiap status harian dihitung ulang (check-in/out, koreksi, mark-daily) dan saat lembur disetujui.
 */
class OvertimeActuals
{
    public function sync(int $employeeId, string $date, ?Attendance $attendance = null): void
    {
        $requests = OvertimeRequest::query()->where('employee_id', $employeeId)->whereDate('date', $date)
            ->whereIn('status', ['APPROVED', 'CANCEL_PENDING'])->get();
        if ($requests->isEmpty()) {
            return;
        }
        $attendance ??= Attendance::query()->where('employee_id', $employeeId)->whereDate('date', $date)->first();

        foreach ($requests as $request) {
            $request->update(['actual_minutes' => self::overlap($request, $attendance)]);
        }
    }

    /** Menit irisan; null bila absen belum lengkap (belum bisa dihitung). */
    public static function overlap(OvertimeRequest $request, ?Attendance $attendance): ?int
    {
        if (! $attendance?->check_in_at || ! $attendance->check_out_at) {
            return null;
        }
        $from = max($request->planned_start, $attendance->check_in_at);
        $to = min($request->planned_end, $attendance->check_out_at);

        return $to->greaterThan($from) ? (int) $from->diffInMinutes($to) : 0;
    }
}
