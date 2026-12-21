<?php

declare(strict_types=1);

namespace App\Domain\Recruitment\Policies;

use App\Domain\Recruitment\Models\JobPosting;
use App\Models\User;

/** Kerangka Tahap 1: default deny; aturan scope data menyusul di tahap modul. */
class JobPostingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('recruitment.manage');
    }

    public function view(User $user, JobPosting $jobPosting): bool
    {
        return $user->can('recruitment.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('recruitment.manage');
    }

    public function update(User $user, JobPosting $jobPosting): bool
    {
        return $user->can('recruitment.manage');
    }

    public function delete(User $user, JobPosting $jobPosting): bool
    {
        return $user->can('recruitment.manage');
    }
}
