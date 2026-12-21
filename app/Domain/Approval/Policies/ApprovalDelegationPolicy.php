<?php

declare(strict_types=1);

namespace App\Domain\Approval\Policies;

use App\Domain\Approval\Models\ApprovalDelegation;
use App\Models\User;

/** Delegasi hanya dikelola oleh delegator; yang sudah lewat tidak bisa dihapus (jejak audit). */
class ApprovalDelegationPolicy
{
    public function view(User $user, ApprovalDelegation $delegation): bool
    {
        return in_array($user->id, [$delegation->delegator_id, $delegation->delegatee_id], true);
    }

    public function delete(User $user, ApprovalDelegation $delegation): bool
    {
        return $delegation->delegator_id === $user->id && $delegation->end_date->toDateString() >= today()->toDateString();
    }
}
