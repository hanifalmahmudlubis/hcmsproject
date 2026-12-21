<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Policies;

use App\Domain\Attendance\Models\AttendanceCorrection;
use App\Models\User;

/**
 * Kerangka (Tahap 1): default deny. Pemilik melihat datanya sendiri; scope tim (resolver atasan)
 * dan aksi update/cancel ditambahkan di tahap modulnya.
 */
class AttendanceCorrectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->employee !== null || $user->can('attendance.view');
    }

    public function view(User $user, AttendanceCorrection $model): bool
    {
        return $user->employee?->id === $model->employee_id || $user->can('attendance.correct');
    }

    public function create(User $user): bool
    {
        return $user->employee !== null;
    }
}
