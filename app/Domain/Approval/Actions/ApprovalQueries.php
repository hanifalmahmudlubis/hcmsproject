<?php

declare(strict_types=1);

namespace App\Domain\Approval\Actions;

use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Domain\Approval\Models\ApprovalDelegation;
use App\Domain\Approval\Models\ApprovalFlow;
use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\Approval\Services\ApprovalService;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/** Query baca modul approval (inbox, detail, delegasi, flow) — controller tetap tipis. */
class ApprovalQueries
{
    private const LIST_RELATIONS = ['requester:id,public_id,full_name', 'flow.steps'];

    public function __construct(private readonly ApprovalService $service) {}

    /** @return LengthAwarePaginator<int, ApprovalRequest> */
    public function inbox(User $user, ?ApprovalRequestType $type = null, int $perPage = 20): LengthAwarePaginator
    {
        return $this->service->inboxQuery($user)
            ->when($type, fn ($q) => $q->whereHas('flow', fn ($f) => $f->where('request_type', $type)))
            ->with(self::LIST_RELATIONS)
            ->orderBy('submitted_at')
            ->paginate(min(max($perPage, 1), 100))
            ->withQueryString();
    }

    /** Detail + timeline. 404 bila bukan partisipan (ApprovalRequestPolicy::view). */
    public function findVisible(User $user, string $publicId): ApprovalRequest
    {
        $request = ApprovalRequest::query()->where('public_id', $publicId)->first();
        abort_if($request === null || $user->cannot('view', $request), 404);

        return $request->load([...self::LIST_RELATIONS, 'approvable', 'actions.actor:id,name', 'actions.onBehalfOf:id,name']);
    }

    /** @return LengthAwarePaginator<int, ApprovalDelegation> */
    public function delegations(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return ApprovalDelegation::query()
            ->where(fn ($q) => $q->where('delegator_id', $user->id)->orWhere('delegatee_id', $user->id))
            ->with(['delegator:id,public_id,name,email', 'delegatee:id,public_id,name,email'])
            ->orderByDesc('start_date')
            ->paginate(min(max($perPage, 1), 100));
    }

    /** Calon delegatee: user aktif selain diri sendiri, cari nama/email (maks 10). @return Collection<int, User> */
    public function delegateCandidates(User $user, string $search): Collection
    {
        $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($search)).'%';

        return User::query()->where('is_active', true)->whereKeyNot($user->id)
            ->where(fn ($q) => $q->where('name', 'ilike', $term)->orWhere('email', 'ilike', $term))
            ->orderBy('name')->limit(10)->get(['id', 'public_id', 'name', 'email']);
    }

    /** Semua jenis pengajuan beserta flow aktifnya (null bila belum diatur). @return array<string, ?ApprovalFlow> */
    public function flowsByType(): array
    {
        $flows = ApprovalFlow::query()->where('is_active', true)->with('steps')->get()->keyBy(fn (ApprovalFlow $f) => $f->request_type->value);

        return collect(ApprovalRequestType::cases())->mapWithKeys(fn ($t) => [$t->value => $flows->get($t->value)])->all();
    }

    public function flow(ApprovalRequestType $type): ApprovalFlow
    {
        return ApprovalFlow::query()->where('request_type', $type)->where('is_active', true)->with('steps')->first()
            ?? (new ApprovalFlow(['request_type' => $type, 'name' => $type->value, 'is_active' => true]))->setRelation('steps', new Collection);
    }

    /** Peta user_id → public_id untuk step bertipe USER (id integer tidak diekspos). @return array<int, string> */
    public function userPublicIds(ApprovalFlow $flow): array
    {
        $ids = $flow->steps->where('approver_type.value', 'USER')->pluck('approver_value')->map(fn ($v) => (int) $v)->all();

        return $ids ? User::query()->whereKey($ids)->pluck('public_id', 'id')->all() : [];
    }
}
