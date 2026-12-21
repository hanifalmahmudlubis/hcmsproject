<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Domain\Attendance\Models\Attendance;
use App\Domain\Employee\Models\Employee;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

/**
 * Absensi milik sendiri, atau karyawan lain bila punya attendance.view DAN dalam Employee::visibleTo.
 * Di luar itu → 404 (docs/09 §3: jangan bocorkan keberadaan data).
 */
trait ResolvesAttendanceEmployee
{
    use FindsVisibleEmployee;

    protected function ownEmployee(User $user): Employee
    {
        return $user->employee ?? throw new AuthorizationException(__('Akun Anda belum terhubung ke data karyawan.'));
    }

    protected function attendanceEmployee(User $user, ?string $employeePublicId): Employee
    {
        if ($employeePublicId === null || $employeePublicId === $user->employee?->public_id) {
            return $this->ownEmployee($user);
        }
        if (! $user->can('attendance.view')) {
            throw (new ModelNotFoundException)->setModel(Employee::class);
        }

        return $this->findVisibleEmployee($user, $employeePublicId);
    }

    protected function visibleAttendance(User $user, string $publicId): Attendance
    {
        $attendance = Str::isUuid($publicId) ? Attendance::query()->where('public_id', $publicId)->first() : null;
        $visible = $attendance && ($attendance->employee_id === $user->employee?->id || ($user->can('view', $attendance)
            && Employee::query()->visibleTo($user)->whereKey($attendance->employee_id)->exists()));

        return $visible ? $attendance : throw (new ModelNotFoundException)->setModel(Attendance::class);
    }
}
