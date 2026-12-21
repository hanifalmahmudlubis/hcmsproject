<?php

declare(strict_types=1);

namespace App\Domain\Approval\Services;

use App\Domain\Approval\Contracts\Approvable;
use App\Domain\Approval\Enums\ApprovalActionType as Act;
use App\Domain\Approval\Enums\ApprovalStatus as Status;
use App\Domain\Approval\Enums\ApproverType;
use App\Domain\Approval\Models\ApprovalAction;
use App\Domain\Approval\Models\ApprovalDelegation;
use App\Domain\Approval\Models\ApprovalFlow;
use App\Domain\Approval\Models\ApprovalFlowStep;
use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\Approval\Notifications\ApprovalNotification;
use App\Domain\Employee\Models\Employee;
use App\Domain\Organization\Services\SupervisorResolver;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Engine approval generik, hanya step berurutan (docs/04). Satu-satunya tempat status pengajuan berubah.
 * Approver di-resolve saat step aktif; delegasi dievaluasi saat aksi (tanggal aksi, docs/04 §7).
 */
class ApprovalService
{
    public function __construct(private readonly SupervisorResolver $resolver) {}

    /** Submit pengajuan: buat instance, catat SUBMIT, aktifkan step pertama yang berlaku. */
    public function start(Approvable&Model $approvable, User $actor): ApprovalRequest
    {
        return DB::transaction(function () use ($approvable, $actor) {
            $flow = ApprovalFlow::query()->where('request_type', $approvable->approvalRequestType())
                ->where('is_active', true)->first()
                ?? throw new DomainError('APPROVAL_FLOW_NOT_FOUND', __('Flow approval untuk jenis pengajuan ini belum diatur.'), 422);

            $exists = ApprovalRequest::query()->where('approvable_type', $approvable->getMorphClass())
                ->where('approvable_id', $approvable->getKey())->exists();
            if ($exists) {
                throw DomainError::conflict('APPROVAL_ALREADY_SUBMITTED', __('Pengajuan ini sudah pernah disubmit.'));
            }

            $request = ApprovalRequest::query()->create([
                'approvable_type' => $approvable->getMorphClass(),
                'approvable_id' => $approvable->getKey(),
                'flow_id' => $flow->id,
                'requester_id' => $approvable->requester()->id,
                'status' => Status::PENDING,
                'submitted_at' => now(),
            ]);
            $this->log($request, $actor, Act::SUBMIT);
            $this->mirror($request, Status::PENDING);
            $this->advance($request, 0);

            return $request;
        });
    }

    /**
     * Aksi approver: APPROVE / REJECT / RETURN. $expectedStep (opsional, dari form) membuat klik ganda → 409.
     */
    public function act(ApprovalRequest $request, User $actor, Act $action, ?string $note = null, ?int $expectedStep = null): ApprovalRequest
    {
        if (! in_array($action, [Act::APPROVE, Act::REJECT, Act::RETURN], true)) {
            throw new DomainError('APPROVAL_ACTION_INVALID', __('Aksi tidak dikenal.'), 422);
        }
        if ($action !== Act::APPROVE && trim((string) $note) === '') {
            throw new DomainError('APPROVAL_NOTE_REQUIRED', __('Catatan wajib diisi untuk menolak atau mengembalikan.'), 422, ['note' => [__('Catatan wajib diisi.')]]);
        }

        return DB::transaction(function () use ($request, $actor, $action, $note, $expectedStep) {
            /** @var ApprovalRequest $locked */
            $locked = ApprovalRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [Status::PENDING, Status::CANCEL_PENDING], true)
                || ($expectedStep !== null && $expectedStep !== $locked->current_step_sequence)) {
                throw DomainError::conflict('APPROVAL_ALREADY_PROCESSED', __('Pengajuan ini sudah diproses.'));
            }

            $onBehalfOf = $this->authorizeActor($locked, $actor);
            $this->log($locked, $actor, $action, $note, $onBehalfOf);
            $cancelling = $locked->status === Status::CANCEL_PENDING;

            match (true) {
                $action === Act::APPROVE => $this->advance($locked, (int) $locked->current_step_sequence),
                $cancelling => $this->finish($locked, Status::APPROVED, runHook: false), // pembatalan ditolak/dikembalikan → tetap APPROVED
                $action === Act::REJECT => $this->finish($locked, Status::REJECTED),
                default => $this->finish($locked, Status::RETURNED),
            };

            return $locked->refresh();
        });
    }

    /** Pemohon mengirim ulang pengajuan yang dikembalikan (RETURNED → PENDING, mulai dari step awal). */
    public function resubmit(ApprovalRequest $request, User $actor): ApprovalRequest
    {
        return $this->asRequester($request, $actor, [Status::RETURNED], function (ApprovalRequest $locked) use ($actor) {
            $locked->update(['status' => Status::PENDING]);
            $this->mirror($locked, Status::PENDING);
            $this->log($locked, $actor, Act::RESUBMIT);
            $this->advance($locked, 0);
        });
    }

    /**
     * Pemohon membatalkan. PENDING/RETURNED → CANCELLED langsung;
     * APPROVED → CANCEL_PENDING dan flow dijalankan ulang untuk menyetujui pembatalan.
     */
    public function cancel(ApprovalRequest $request, User $actor, ?string $note = null): ApprovalRequest
    {
        return $this->asRequester($request, $actor, [Status::PENDING, Status::RETURNED, Status::APPROVED], function (ApprovalRequest $locked) use ($actor, $note) {
            $this->log($locked, $actor, Act::CANCEL, $note);
            if ($locked->status === Status::APPROVED) {
                $locked->update(['status' => Status::CANCEL_PENDING, 'completed_at' => null]);
                $this->mirror($locked, Status::CANCEL_PENDING);
                $this->advance($locked, 0);
            } else {
                $this->finish($locked, Status::CANCELLED);
            }
        });
    }

    /** Boleh $user bertindak pada step aktif? (dipakai Policy & inbox UI). */
    public function canAct(ApprovalRequest $request, User $user): bool
    {
        try {
            $this->authorizeActor($request, $user);

            return in_array($request->status, [Status::PENDING, Status::CANCEL_PENDING], true);
        } catch (DomainError) {
            return false;
        }
    }

    /**
     * Pengajuan yang menunggu aksi $user: approver langsung, delegatee aktif, atau pemegang role step.
     *
     * @return Builder<ApprovalRequest>
     */
    public function inboxQuery(User $user): Builder
    {
        $today = today()->toDateString();

        return ApprovalRequest::query()
            ->whereIn('status', [Status::PENDING, Status::CANCEL_PENDING])
            ->whereDoesntHave('requester', fn ($q) => $q->where('user_id', $user->id))
            ->where(fn (Builder $q) => $q
                ->where('current_approver_id', $user->id)
                ->orWhereIn('current_role', $user->getRoleNames()->all())
                ->orWhereExists(fn ($d) => $d->from('approval_delegations as d')
                    ->join('approval_flows as f', 'f.id', '=', 'approval_requests.flow_id')
                    ->whereColumn('d.delegator_id', 'approval_requests.current_approver_id')
                    ->where('d.delegatee_id', $user->id)
                    ->where('d.start_date', '<=', $today)->where('d.end_date', '>=', $today)
                    ->where(fn ($t) => $t->whereNull('d.request_type')->orWhereColumn('d.request_type', 'f.request_type'))));
    }

    /** Aktifkan step berikutnya setelah $afterSequence yang kondisinya terpenuhi; tanpa step tersisa → final. */
    private function advance(ApprovalRequest $request, int $afterSequence): void
    {
        $approvable = $request->approvable;
        $requester = $approvable->requester();
        $context = $approvable->approvalContext();

        $steps = ApprovalFlowStep::query()->where('flow_id', $request->flow_id)
            ->where('sequence', '>', $afterSequence)->orderBy('sequence')->get();

        foreach ($steps as $step) {
            if (! $this->conditionMet($step->condition, $context)) {
                continue;
            }
            [$userId, $role] = $this->resolveApprover($step, $requester);
            if ($userId === null && $role === null) {
                continue; // approver tidak ter-resolve / = pemohon → lompat (docs/04 §6.2, docs/03 puncak hierarki)
            }

            $request->update(['current_step_sequence' => $step->sequence, 'current_approver_id' => $userId, 'current_role' => $role]);
            $this->notifyApprovers($request, $userId, $role);

            return;
        }

        $this->finish($request, $request->status === Status::CANCEL_PENDING ? Status::CANCELLED : Status::APPROVED);
    }

    /** @return array{0: ?int, 1: ?string} [user_id, role] */
    private function resolveApprover(ApprovalFlowStep $step, Employee $requester): array
    {
        $employee = match ($step->approver_type) {
            ApproverType::DIRECT_SUPERIOR => $this->resolver->atasanLangsung($requester),
            ApproverType::SUPERIOR_AT_LEVEL => $this->resolver->atasanPadaLevel($requester, (int) $step->approver_value),
            ApproverType::ROLE => null,
            ApproverType::USER => null,
        };

        return match ($step->approver_type) {
            ApproverType::ROLE => [null, (string) $step->approver_value],
            ApproverType::USER => (int) $step->approver_value === $requester->user_id ? [null, null] : [(int) $step->approver_value, null],
            // shortcut: atasan tanpa akun user dilewati (naik ke step berikutnya); bila perlu, resolver dapat naik level.
            default => [$employee?->user_id && $employee->user_id !== $requester->user_id ? $employee->user_id : null, null],
        };
    }

    /** Operator v1: > >= < <= == in; plus {"any": [...]} / {"all": [...]} (TODO(verify): format OR, lihat docs/17 catatan Tahap 1). */
    private function conditionMet(?array $condition, array $context): bool
    {
        if (! $condition) {
            return true;
        }
        if (isset($condition['any'])) {
            return collect($condition['any'])->contains(fn ($c) => $this->conditionMet($c, $context));
        }
        if (isset($condition['all'])) {
            return collect($condition['all'])->every(fn ($c) => $this->conditionMet($c, $context));
        }

        $actual = $context[$condition['field'] ?? ''] ?? null;
        $expected = $condition['value'] ?? null;

        return match ($condition['op'] ?? null) {
            '>' => $actual > $expected,
            '>=' => $actual >= $expected,
            '<' => $actual < $expected,
            '<=' => $actual <= $expected,
            '==' => $actual == $expected,
            'in' => in_array($actual, (array) $expected, false),
            default => throw new DomainError('APPROVAL_CONDITION_INVALID', __('Operator kondisi flow tidak dikenal.'), 500),
        };
    }

    /** @return int|null on_behalf_of user id (delegasi) */
    private function authorizeActor(ApprovalRequest $request, User $actor): ?int
    {
        $deny = new DomainError('APPROVAL_NOT_ALLOWED', __('Anda bukan approver pengajuan ini.'), 403);

        if ($request->requester()->value('user_id') === $actor->id) {
            throw $deny; // pemohon ≠ approver
        }
        if ($request->current_role !== null) {
            return $actor->hasRole($request->current_role) ? null : throw $deny;
        }
        if ($request->current_approver_id === $actor->id) {
            return null;
        }

        $type = $request->flow()->value('request_type');
        $delegated = ApprovalDelegation::query()
            ->where('delegator_id', $request->current_approver_id)->where('delegatee_id', $actor->id)
            ->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())
            ->where(fn ($q) => $q->whereNull('request_type')->orWhere('request_type', $type))
            ->exists();

        return $delegated ? $request->current_approver_id : throw $deny;
    }

    /** @param list<Status> $allowed */
    private function asRequester(ApprovalRequest $request, User $actor, array $allowed, callable $then): ApprovalRequest
    {
        return DB::transaction(function () use ($request, $actor, $allowed, $then) {
            /** @var ApprovalRequest $locked */
            $locked = ApprovalRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->requester()->value('user_id') !== $actor->id) {
                throw new DomainError('APPROVAL_NOT_ALLOWED', __('Hanya pemohon yang dapat melakukan aksi ini.'), 403);
            }
            if (! in_array($locked->status, $allowed, true)) {
                throw DomainError::conflict('APPROVAL_INVALID_STATE', __('Status pengajuan tidak memungkinkan aksi ini.'));
            }
            $then($locked);

            return $locked->refresh();
        });
    }

    private function finish(ApprovalRequest $request, Status $status, bool $runHook = true): void
    {
        $request->update([
            'status' => $status, 'current_approver_id' => null, 'current_role' => null,
            'current_step_sequence' => null, 'completed_at' => $status === Status::RETURNED ? null : now(),
        ]);

        // Hook dipanggil SEBELUM status pengajuan dicerminkan: hook masih bisa membaca status lama
        // (mis. onCancelled membedakan batal dari PENDING vs dari CANCEL_PENDING).
        $approvable = $request->approvable;
        match ($runHook ? $status : null) {
            Status::APPROVED => $approvable->onApproved(),
            Status::REJECTED => $approvable->onRejected(),
            Status::CANCELLED => $approvable->onCancelled(),
            default => null,
        };
        $this->mirror($request, $status);

        if ($user = $approvable->requester()->user) {
            $user->notify(new ApprovalNotification($request, 'status'));
        }
    }

    /** Samakan kolom `status` pengajuan modul (bila ada) dengan status approval — satu sumber kebenaran. */
    private function mirror(ApprovalRequest $request, Status $status): void
    {
        $approvable = $request->approvable()->first();
        if ($approvable && array_key_exists('status', $approvable->getAttributes())) {
            $approvable->forceFill(['status' => $status->value])->save();
        }
        $request->setRelation('approvable', $approvable);
    }

    private function notifyApprovers(ApprovalRequest $request, ?int $userId, ?string $role): void
    {
        $users = $userId ? User::query()->whereKey($userId)->get() : User::role($role)->where('is_active', true)->get();
        $requesterUserId = $request->requester()->value('user_id');
        Notification::send($users->reject(fn (User $u) => $u->id === $requesterUserId), new ApprovalNotification($request, 'pending'));
    }

    private function log(ApprovalRequest $request, User $actor, Act $action, ?string $note = null, ?int $onBehalfOf = null): void
    {
        ApprovalAction::query()->create([
            'approval_request_id' => $request->id, 'step_sequence' => $request->current_step_sequence,
            'actor_id' => $actor->id, 'on_behalf_of_id' => $onBehalfOf, 'action' => $action, 'note' => $note,
        ]);
        activity('approval')->performedOn($request)->causedBy($actor)->event(strtolower($action->value))
            ->withProperties(['step' => $request->current_step_sequence, 'on_behalf_of' => $onBehalfOf])->log($action->value);
    }
}
