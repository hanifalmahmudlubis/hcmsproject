<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Actions;

use App\Domain\Attendance\Models\Attendance;
use App\Domain\Employee\Models\Employee;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** Query baca absensi (riwayat, hari ini, rekap). Scope karyawan lewat Employee::visibleTo. */
class AttendanceQueries
{
    /** Absensi hari ini (tanggal lokal) atau check-in terbuka dari shift malam kemarin. */
    public function today(Employee $employee): ?Attendance
    {
        $today = CarbonImmutable::now(Attendance::timezoneFor($employee))->toDateString();

        return Attendance::query()->with('workLocation')->where('employee_id', $employee->id)
            ->where(fn (Builder $q) => $q->where('date', $today)->orWhere(fn (Builder $o) => $o->whereNull('check_out_at')
                ->where('check_in_at', '>=', now()->subHours((int) config('hcms.attendance.max_shift_hours')))))
            ->orderByDesc('date')->first();
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} hari pertama & terakhir bulan "YYYY-MM" (default bulan ini). */
    public static function monthRange(?string $month): array
    {
        $start = $month ? CarbonImmutable::createFromFormat('!Y-m', $month) : CarbonImmutable::now(config('hcms.display_timezone'))->startOfMonth();

        return [$start->startOfMonth(), $start->endOfMonth()];
    }

    /** @return Collection<int, Attendance> */
    public function month(Employee $employee, ?string $month): Collection
    {
        [$from, $to] = self::monthRange($month);

        return Attendance::query()->with('workLocation')->where('employee_id', $employee->id)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])->orderBy('date')->get();
    }

    /**
     * Karyawan untuk rekap: dalam scope user, opsional unit (kode, jabatan aktif hari ini).
     *
     * @return Builder<Employee>
     */
    public function summaryEmployees(User $user, ?string $orgUnitCode): Builder
    {
        $today = now(config('hcms.display_timezone'))->toDateString();

        return Employee::query()->visibleTo($user)
            ->when($orgUnitCode, fn (Builder $q, string $code) => $q->whereHas('assignments', fn (Builder $a) => $a->activeOn($today)
                ->whereHas('position.orgUnit', fn (Builder $u) => $u->where('code', $code))))
            ->orderBy('full_name')->orderBy('id');
    }

    /**
     * Jumlah hari per status per karyawan dalam bulan.
     *
     * @param  list<int>  $employeeIds
     * @return array<int, array<string, int>> employee_id => [STATUS => jumlah]
     */
    public function statusCounts(array $employeeIds, ?string $month): array
    {
        [$from, $to] = self::monthRange($month);
        $counts = [];
        Attendance::query()->whereIn('employee_id', $employeeIds)->whereNotNull('status')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('employee_id', 'status')->selectRaw('employee_id, status, count(*) as total')->toBase()->get()
            ->each(function ($row) use (&$counts) {
                $counts[$row->employee_id][$row->status] = (int) $row->total;
            });

        return $counts;
    }
}
