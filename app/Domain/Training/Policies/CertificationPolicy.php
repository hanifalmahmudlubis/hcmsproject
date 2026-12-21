<?php

declare(strict_types=1);

namespace App\Domain\Training\Policies;

use App\Domain\Training\Models\Certification;
use App\Models\User;

/** Kerangka Tahap 1: default deny; aturan scope data menyusul di tahap modul. */
class CertificationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('training.manage');
    }

    public function view(User $user, Certification $certification): bool
    {
        return $user->can('training.manage')
            || $certification->employee_id === $user->employee?->id;
    }

    public function create(User $user): bool
    {
        return $user->can('training.manage');
    }

    public function update(User $user, Certification $certification): bool
    {
        return $user->can('training.manage');
    }

    public function delete(User $user, Certification $certification): bool
    {
        return $user->can('training.manage');
    }
}
