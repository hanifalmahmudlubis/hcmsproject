<?php

declare(strict_types=1);

namespace App\Domain\System\Actions;

use App\Domain\Announcement\Actions\VisibleAnnouncements;
use App\Domain\Approval\Actions\ApprovalQueries;
use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\Attendance\Actions\AttendanceQueries;
use App\Domain\Attendance\Models\Attendance;
use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Models\Employee;
use App\Domain\Leave\Models\LeaveBalance;
use App\Domain\Leave\Services\LeaveBalanceService;
use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Models\PayrollRun;
use App\Models\User;

/** Data widget Beranda per role (docs/10 §3). Hanya baca; scope tim lewat Employee::visibleTo. */
class DashboardSummary
{
    public function __construct(
        private readonly AttendanceQueries $attendance,
        private readonly ApprovalQueries $approvals,
        private readonly VisibleAnnouncements $announcements,
        private readonly LeaveBalanceService $leave,
    ) {}

    /** @return array<string, mixed> */
    public function handle(User $user): array
    {
        $employee = $user->employee;

        return [
            'employee' => $employee,
            'inbox' => $this->approvals->inbox($user, perPage: 5),
            'announcements' => $this->announcements->handle($user)->take(3),
            'team' => $user->can('attendance.view') ? $this->teamToday($user) : null,
            'payrollRun' => $user->can('viewAny', PayrollRun::class) ? PayrollRun::query()->with('period')->latest('id')->first() : null,
            ...($employee ? $this->own($user, $employee) : []),
        ];
    }

    /** @return array<string, mixed> */
    private function own(User $user, Employee $employee): array
    {
        $requests = ApprovalRequest::query()->where('requester_id', $employee->id);

        return [
            'today' => $this->attendance->today($employee),
            'tz' => Attendance::timezoneFor($employee),
            // Saldo yang belum pernah dibuka belum punya baris (dibuat malas) → null, bukan 0.
            'leaveBalance' => LeaveBalance::query()->where('employee_id', $employee->id)
                ->where('year', now(config('hcms.display_timezone'))->year)->get()
                ->whenNotEmpty(fn ($rows) => $rows->sum(fn (LeaveBalance $b) => $this->leave->available($b)), fn () => null),
            'pendingCount' => (clone $requests)->whereNull('completed_at')->count(),
            'requests' => $requests->with('flow')->latest('submitted_at')->limit(5)->get(),
            'payslip' => PayrollItem::query()->ownPublished($user)->with('run.period')->first(),
        ];
    }

    /** @return array{total: int, counts: array<string, int>, missing: int} kehadiran hari ini karyawan aktif dalam scope */
    private function teamToday(User $user): array
    {
        $scope = Employee::query()->visibleTo($user)->where('employees.status', EmployeeStatus::ACTIVE);
        $total = (clone $scope)->count();
        $rows = Attendance::query()->where('date', now(config('hcms.display_timezone'))->toDateString())
            ->whereIn('employee_id', $scope->select('employees.id'))
            ->selectRaw("coalesce(status, 'HADIR') as s, count(*) as total")->groupBy('s')->toBase()->pluck('total', 's');
        $counts = $rows->map(fn ($n) => (int) $n)->all();

        return ['total' => $total, 'counts' => $counts, 'missing' => max(0, $total - array_sum($counts))];
    }
}
