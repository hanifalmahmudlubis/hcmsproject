<?php

declare(strict_types=1);

namespace App\Domain\Training\Policies;

use App\Domain\Training\Models\Training;
use App\Models\User;

/** Kerangka Tahap 1: default deny; aturan scope data menyusul di tahap modul. */
class TrainingPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Training $training): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('training.manage');
    }

    public function update(User $user, Training $training): bool
    {
        return $user->can('training.manage');
    }

    public function delete(User $user, Training $training): bool
    {
        return $user->can('training.manage');
    }
}
