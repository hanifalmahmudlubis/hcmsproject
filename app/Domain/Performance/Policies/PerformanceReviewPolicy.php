<?php

declare(strict_types=1);

namespace App\Domain\Performance\Policies;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Models\PerformanceReview;
use App\Models\User;

/** Lihat: pemilik, atasan dalam scope (visibleTo), HR. Aksi penilaian: pemilik / atasan langsung (reviewer) / HR. */
class PerformanceReviewPolicy
{
    public function view(User $user, PerformanceReview $review): bool
    {
        return $this->owner($user, $review)
            || Employee::query()->visibleTo($user)->whereKey($review->employee_id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('performance.manage');
    }

    public function selfAssess(User $user, PerformanceReview $review): bool
    {
        return $this->owner($user, $review);
    }

    /** Atasan langsung; HR sebagai cadangan hanya bila review belum punya atasan (puncak hierarki). */
    public function assess(User $user, PerformanceReview $review): bool
    {
        if ($review->reviewer_id !== null) {
            return $user->employee?->id === $review->reviewer_id && ! $this->owner($user, $review);
        }

        return $user->can('performance.manage') && ! $this->owner($user, $review);
    }

    public function finalize(User $user, PerformanceReview $review): bool
    {
        return $user->can('performance.manage');
    }

    private function owner(User $user, PerformanceReview $review): bool
    {
        return $user->employee?->id === $review->employee_id;
    }
}
