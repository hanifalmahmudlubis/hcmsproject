<?php

declare(strict_types=1);

namespace App\Domain\Organization\Policies;

use App\Domain\Organization\Models\Grade;
use App\Models\User;

/** Kerangka Tahap 1 — default deny selain cek permission (docs/09). */
class GradePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('org.view');
    }

    public function view(User $user, Grade $model): bool
    {
        return $user->can('org.view');
    }

    public function create(User $user): bool
    {
        return $user->can('org.manage');
    }

    public function update(User $user, Grade $model): bool
    {
        return $user->can('org.manage');
    }
}
