<?php

declare(strict_types=1);

namespace App\Domain\Recruitment\Policies;

use App\Domain\Recruitment\Enums\RequisitionStatus;
use App\Domain\Recruitment\Models\JobRequisition;
use App\Models\User;

/** Pemohon (recruitment.request) melihat/mengubah miliknya; recruiter (recruitment.manage) melihat semua. */
class JobRequisitionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('recruitment.request') || $user->can('recruitment.manage');
    }

    public function view(User $user, JobRequisition $jobRequisition): bool
    {
        return $user->can('recruitment.manage') || $jobRequisition->requested_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->employee !== null && $this->viewAny($user);
    }

    /** Edit hanya oleh pemohon saat dikembalikan approver. */
    public function update(User $user, JobRequisition $jobRequisition): bool
    {
        return $jobRequisition->requested_by === $user->id && $jobRequisition->status === RequisitionStatus::RETURNED;
    }

    public function delete(User $user, JobRequisition $jobRequisition): bool
    {
        return false;
    }
}
