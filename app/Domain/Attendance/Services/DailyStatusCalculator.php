<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Services;

use App\Domain\Attendance\Enums\AttendanceStatus as S;
use App\Domain\Attendance\Models\Attendance;
use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Domain\Employee\Models\Employee;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Overtime\Services\OvertimeActuals;
use App\Domain\Permission\Models\PermissionRequest;
use Carbon\CarbonImmutable;

/**
 * Status harian (FR-ATT-06) dihitung ulang dari sumber — idempotent (rules/attendance.md).
 * Prioritas: CUTI/SAKIT → DINAS → (tanpa check-in) IZIN → LIBUR → TELAT/PULANG_CEPAT/HADIR → ALPHA (hari lewat).
 * CANCEL_PENDING tetap dihitung disetujui sampai pembatalan disetujui.
 */
class DailyStatusCalculator
{
    private const APPROVED = ['APPROVED', 'CANCEL_PENDING'];

    public function __construct(private readonly WorkdayCalendar $calendar) {}

    /** Hitung & simpan status untuk satu karyawan/tanggal. Baris dibuat bila belum ada dan status tidak null. */
    public function recompute(Employee $employee, string $date, ?Attendance $attendance = null): ?Attendance
    {
        $attendance ??= Attendance::query()->where('employee_id', $employee->id)->where('date', $date)->first();
        [$status, $late, $early] = $this->evaluate($employee, $date, $attendance);

        if (! $attendance && $status === null) {
            return null;
        }

        $attendance ??= new Attendance(['employee_id' => $employee->id, 'date' => $date]);
        $attendance->fill(['status' => $status, 'late_minutes' => $late, 'early_leave_minutes' => $early])->save();
        app(OvertimeActuals::class)->sync($employee->id, $date, $attendance);

        return $attendance;
    }

    /** @return array{0: ?S, 1: int, 2: int} */
    public function evaluate(Employee $employee, string $date, ?Attendance $attendance): array
    {
        $leave = LeaveRequest::query()->with('leaveType:id,code')->where('employee_id', $employee->id)
            ->whereIn('status', self::APPROVED)->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date)->first();
        if ($leave) {
            return [$leave->leaveType?->code === 'SICK' ? S::SAKIT : S::CUTI, 0, 0];
        }

        $onTrip = BusinessTrip::query()->whereIn('status', [...self::APPROVED, 'COMPLETED'])
            ->whereDate('depart_date', '<=', $date)->whereDate('return_date', '>=', $date)
            ->where(fn ($q) => $q->where('requester_id', $employee->id)
                ->orWhereHas('participants', fn ($p) => $p->whereKey($employee->id)))->exists();
        if ($onTrip) {
            return [S::DINAS, 0, 0];
        }

        $checkedIn = $attendance?->check_in_at !== null;
        $permitted = PermissionRequest::query()->where('employee_id', $employee->id)
            ->whereIn('status', self::APPROVED)->whereDate('date', $date)->exists();
        if (! $checkedIn && $permitted) {
            return [S::IZIN, 0, 0];
        }

        $schedule = $employee->workSchedule;
        if (! $this->calendar->isWorkday($schedule, $date)) {
            return [S::LIBUR, 0, 0];
        }

        if ($checkedIn) {
            [$status, $late, $early] = $this->punctuality($employee, $date, $attendance);

            // FR-PRM-05: izin disetujui → tidak dianggap telat/pulang cepat (menit tetap dicatat).
            // shortcut: seluruh hari dimaafkan tanpa mencocokkan jam izin; cocokkan rentang jam bila HR butuh.
            return [$permitted && $status !== S::HADIR ? S::HADIR : $status, $late, $early];
        }

        $tz = $employee->workLocation?->timezone ?? config('hcms.display_timezone');

        return [CarbonImmutable::parse($date, $tz)->isBefore(CarbonImmutable::now($tz)->startOfDay()) ? S::ALPHA : null, 0, 0];
    }

    /** @return array{0: S, 1: int, 2: int} */
    private function punctuality(Employee $employee, string $date, Attendance $attendance): array
    {
        $schedule = $employee->workSchedule;
        if (! $schedule) {
            return [S::HADIR, 0, 0];
        }

        $tz = $attendance->workLocation?->timezone ?? $employee->workLocation?->timezone ?? config('hcms.display_timezone');
        $start = CarbonImmutable::parse("$date {$schedule->start_time}", $tz);
        $end = CarbonImmutable::parse("$date {$schedule->end_time}", $tz);
        if ($end->lessThanOrEqualTo($start)) {
            $end = $end->addDay(); // shift malam lintas tanggal
        }

        $late = max(0, (int) $start->diffInMinutes($attendance->check_in_at, false));
        $early = $attendance->check_out_at ? max(0, (int) $attendance->check_out_at->diffInMinutes($end, false)) : 0;

        return [match (true) {
            $late > $schedule->late_tolerance_min => S::TELAT,
            $early > 0 => S::PULANG_CEPAT,
            default => S::HADIR,
        }, $late, $early];
    }
}
