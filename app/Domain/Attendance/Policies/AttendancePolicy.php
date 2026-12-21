<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Policies;

use App\Domain\Attendance\Models\Attendance;
use App\Models\User;

/**
 * Kerangka (Tahap 1): default deny. Pemilik melihat datanya sendiri; scope tim (resolver atasan)
 * dan aksi update/cancel ditambahkan di tahap modulnya.
 */
class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->employee !== null || $user->can('attendance.view');
    }

    public function view(User $user, Attendance $model): bool
    {
        // Selain pemilik: attendance.view + karyawan dalam Employee::visibleTo (dicek di controller → 404).
        return $user->employee?->id === $model->employee_id || $user->can('attendance.view');
    }

    public function create(User $user): bool
    {
        return $user->employee !== null;
    }
}
