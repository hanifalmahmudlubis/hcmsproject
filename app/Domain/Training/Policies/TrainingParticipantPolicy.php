<?php

declare(strict_types=1);

namespace App\Domain\Training\Policies;

use App\Domain\Training\Models\TrainingParticipant;
use App\Models\User;

/** Kerangka Tahap 1: default deny; aturan scope data menyusul di tahap modul. */
class TrainingParticipantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('training.manage');
    }

    public function view(User $user, TrainingParticipant $trainingParticipant): bool
    {
        return $user->can('training.manage')
            || $trainingParticipant->employee_id === $user->employee?->id;
    }

    public function create(User $user): bool
    {
        return $user->can('training.manage');
    }

    public function update(User $user, TrainingParticipant $trainingParticipant): bool
    {
        return $user->can('training.manage');
    }

    public function delete(User $user, TrainingParticipant $trainingParticipant): bool
    {
        return $user->can('training.manage');
    }
}
