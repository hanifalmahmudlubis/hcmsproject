<?php

declare(strict_types=1);

namespace App\Domain\Performance\Policies;

use App\Domain\Performance\Models\PerformanceReview;
use App\Models\User;

/** Kerangka Tahap 1: default deny. Scope tim (atasan) ditambah di Tahap 10 bersama resolver atasan. */
class PerformanceReviewPolicy
{
    public function view(User $user, PerformanceReview $review): bool
    {
        return $user->can('performance.manage') || $review->employee->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('performance.manage');
    }
}
