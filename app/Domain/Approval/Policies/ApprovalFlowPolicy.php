<?php

declare(strict_types=1);

namespace App\Domain\Approval\Policies;

use App\Domain\Approval\Models\ApprovalFlow;
use App\Models\User;

/**
 * Kerangka Tahap 1 — default deny: method yang tidak didefinisikan = ditolak.
 */
class ApprovalFlowPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('approval.flow.manage');
    }

    public function view(User $user, ApprovalFlow $approvalFlow): bool
    {
        return $user->can('approval.flow.manage');
    }

    public function update(User $user, ApprovalFlow $approvalFlow): bool
    {
        return $user->can('approval.flow.manage');
    }
}
