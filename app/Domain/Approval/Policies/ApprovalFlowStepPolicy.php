<?php

declare(strict_types=1);

namespace App\Domain\Approval\Policies;

use App\Domain\Approval\Models\ApprovalFlowStep;
use App\Models\User;

/**
 * Kerangka Tahap 1 — default deny: method yang tidak didefinisikan = ditolak.
 */
class ApprovalFlowStepPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('approval.flow.manage');
    }

    public function view(User $user, ApprovalFlowStep $approvalFlowStep): bool
    {
        return $user->can('approval.flow.manage');
    }

    public function update(User $user, ApprovalFlowStep $approvalFlowStep): bool
    {
        return $user->can('approval.flow.manage');
    }
}
