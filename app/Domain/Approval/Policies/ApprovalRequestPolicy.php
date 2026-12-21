<?php

declare(strict_types=1);

namespace App\Domain\Approval\Policies;

use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\Approval\Services\ApprovalService;
use App\Models\User;

/**
 * Hanya partisipan yang boleh melihat: pemohon, approver step aktif (termasuk delegatee/role),
 * atau yang pernah bertindak (actor/on_behalf_of). Admin flow tidak otomatis boleh membaca pengajuan.
 * Controller mengubah view=false menjadi 404 agar keberadaan data tidak bocor (docs/09 §3).
 */
class ApprovalRequestPolicy
{
    public function __construct(private readonly ApprovalService $service) {}

    public function view(User $user, ApprovalRequest $request): bool
    {
        return $this->isRequester($user, $request)
            || $this->service->canAct($request, $user)
            || $request->actions()->where(fn ($q) => $q->where('actor_id', $user->id)->orWhere('on_behalf_of_id', $user->id))->exists();
    }

    public function act(User $user, ApprovalRequest $request): bool
    {
        return $this->service->canAct($request, $user);
    }

    public function isRequester(User $user, ApprovalRequest $request): bool
    {
        return $request->requester()->where('user_id', $user->id)->exists();
    }
}
