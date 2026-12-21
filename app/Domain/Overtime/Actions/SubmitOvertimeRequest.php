<?php

declare(strict_types=1);

namespace App\Domain\Overtime\Actions;

use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Services\WorkdayCalendar;
use App\Domain\Employee\Models\Employee;
use App\Domain\Organization\Services\SupervisorResolver;
use App\Domain\Overtime\Enums\OvertimeRequestStatus as St;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Ajukan rencana lembur (FR-OT-01/04/05). Jam lokal lokasi kerja; jam selesai ≤ mulai = lewat tengah malam.
 * Batas harian/mingguan dihitung dari rencana pengajuan aktif (bukan aktual) agar bisa diblok sebelum lembur.
 */
class SubmitOvertimeRequest
{
    public const ACTIVE = [St::PENDING, St::RETURNED, St::APPROVED, St::CANCEL_PENDING];

    public function __construct(
        private readonly ApprovalService $approvals,
        private readonly WorkdayCalendar $calendar,
        private readonly SupervisorResolver $resolver,
    ) {}

    /** @param array{date: string, start_time: string, end_time: string, reason: string} $data */
    public function handle(Employee $employee, User $actor, array $data): OvertimeRequest
    {
        $tz = Attendance::timezoneFor($employee);
        $date = CarbonImmutable::parse($data['date'], $tz)->startOfDay();
        $start = CarbonImmutable::parse("{$data['date']} {$data['start_time']}", $tz);
        $end = CarbonImmutable::parse("{$data['date']} {$data['end_time']}", $tz);
        if ($end->lessThanOrEqualTo($start)) {
            $end = $end->addDay();
        }
        $minutes = (int) $start->diffInMinutes($end);
        [$start, $end] = [$start->utc(), $end->utc()]; // binding query tanpa offset dibaca UTC oleh Postgres
        $fail = fn (string $code, string $msg, string $field = 'date') => new DomainError($code, $msg, 422, [$field => [$msg]]);

        if ($date->lessThan(CarbonImmutable::today($tz))) {
            throw $fail('OVERTIME_DATE_PAST', __('Lembur diajukan sebelum dilaksanakan (tanggal tidak boleh di masa lalu).'));
        }
        if (! $this->resolver->primaryPosition($employee, $date)?->overtime_eligible) {
            throw new DomainError('OVERTIME_NOT_ELIGIBLE', __('Jabatan Anda tidak berhak atas lembur.'), 403);
        }

        return DB::transaction(function () use ($employee, $actor, $data, $date, $start, $end, $minutes, $fail) {
            Employee::query()->whereKey($employee->id)->lockForUpdate()->first(); // serialisasi cek batas & overlap

            $active = OvertimeRequest::query()->where('employee_id', $employee->id)->whereIn('status', self::ACTIVE);
            if ((clone $active)->where('planned_start', '<', $end)->where('planned_end', '>', $start)->exists()) {
                throw DomainError::conflict('OVERTIME_OVERLAP', __('Jam lembur bertabrakan dengan pengajuan lain.'));
            }

            $planned = fn ($q) => (int) $q->get(['planned_start', 'planned_end'])
                ->sum(fn ($r) => $r->planned_start->diffInMinutes($r->planned_end));
            $daily = $planned((clone $active)->whereDate('date', $date->toDateString())) + $minutes;
            if ($daily > config('hcms.overtime.max_daily_minutes')) {
                throw $fail('OVERTIME_DAILY_LIMIT', __('Melebihi batas lembur :n jam per hari.', ['n' => config('hcms.overtime.max_daily_minutes') / 60]), 'end_time');
            }
            $weekly = $planned((clone $active)->whereBetween('date', [$date->startOfWeek()->toDateString(), $date->endOfWeek()->toDateString()])) + $minutes;
            if ($weekly > config('hcms.overtime.max_weekly_minutes')) {
                throw $fail('OVERTIME_WEEKLY_LIMIT', __('Melebihi batas lembur :n jam per minggu.', ['n' => config('hcms.overtime.max_weekly_minutes') / 60]), 'end_time');
            }

            $overtime = OvertimeRequest::query()->create([
                'employee_id' => $employee->id, 'date' => $date->toDateString(), 'planned_start' => $start, 'planned_end' => $end,
                'reason' => $data['reason'], 'is_holiday' => ! $this->calendar->isWorkday($employee->workSchedule, $date), 'status' => St::PENDING,
            ]);
            $this->approvals->start($overtime, $actor);

            return $overtime;
        });
    }
}
