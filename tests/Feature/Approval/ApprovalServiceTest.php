<?php

use App\Domain\Approval\Enums\ApprovalActionType as Act;
use App\Domain\Approval\Enums\ApprovalStatus as Status;
use App\Domain\Approval\Models\ApprovalAction;
use App\Domain\Approval\Models\ApprovalDelegation;
use App\Domain\Approval\Models\ApprovalFlow;
use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Models\Position;
use App\Support\Exceptions\DomainError;
use Tests\Fixtures\DummyApprovable;

/**
 * Struktur: Manager(BOD-2) → Kasi(BOD-4) → Staf. Flow LEAVE: 1 atasan langsung,
 * 2 BOD-2 bila days > 5, 3 role hr_admin.
 */
beforeEach(function () {
    DummyApprovable::createTable();
    $this->service = app(ApprovalService::class);

    $flow = ApprovalFlow::query()->create(['request_type' => 'LEAVE', 'name' => 'Cuti', 'is_active' => true]);
    $flow->steps()->createMany([
        ['sequence' => 1, 'name' => 'Atasan', 'approver_type' => 'DIRECT_SUPERIOR'],
        ['sequence' => 2, 'name' => 'BOD-2', 'approver_type' => 'SUPERIOR_AT_LEVEL', 'approver_value' => '2', 'condition' => ['field' => 'days', 'op' => '>', 'value' => 5]],
        ['sequence' => 3, 'name' => 'HRD', 'approver_type' => 'ROLE', 'approver_value' => 'hr_admin'],
    ]);

    $this->pos['mgr'] = Position::factory()->structural(2)->create();
    $this->pos['kasi'] = Position::factory()->structural(4)->reportsTo($this->pos['mgr'])->create();
    $this->pos['staf'] = Position::factory()->reportsTo($this->pos['kasi'])->create();

    $this->person = function (?string $pos, string ...$roles): array {
        $user = userWithRole(...$roles);
        $emp = Employee::factory()->withUser($user)->create();
        if ($pos) {
            EmployeeAssignment::factory()->create(['employee_id' => $emp->id, 'position_id' => $this->pos[$pos]->id]);
        }

        return [$user, $emp];
    };

    [$this->mgrUser] = ($this->person)('mgr', 'manager');
    [$this->kasiUser] = ($this->person)('kasi', 'manager');
    [$this->stafUser, $this->staf] = ($this->person)('staf');
    [$this->hr1] = ($this->person)(null, 'hr_admin');
    [$this->hr2] = ($this->person)(null, 'hr_admin');

    $this->submit = fn (int $days = 1, ?Employee $by = null) => $this->service->start(
        DummyApprovable::query()->create(['employee_id' => ($by ?? $this->staf)->id, 'days' => $days]),
        ($by ?? $this->staf)->user,
    );
});

it('runs the full chain and calls onApproved once', function () {
    $req = ($this->submit)();
    expect($req->current_approver_id)->toBe($this->kasiUser->id)->and($req->current_step_sequence)->toBe(1);

    $req = $this->service->act($req, $this->kasiUser, Act::APPROVE);
    expect($req->current_role)->toBe('hr_admin')->and($req->current_step_sequence)->toBe(3); // step 2 dilewati (days ≤ 5)

    $req = $this->service->act($req, $this->hr1, Act::APPROVE);
    expect($req->status)->toBe(Status::APPROVED)
        ->and($req->completed_at)->not->toBeNull()
        ->and($req->approvable->fresh()->hooks)->toBe(['approved'])
        ->and($req->actions()->pluck('action')->map->value->all())->toBe(['SUBMIT', 'APPROVE', 'APPROVE']);
});

it('activates conditional steps when the condition holds', function () {
    $req = $this->service->act(($this->submit)(6), $this->kasiUser, Act::APPROVE);
    expect($req->current_approver_id)->toBe($this->mgrUser->id)->and($req->current_step_sequence)->toBe(2);
});

it('TC-APV-01: rejects actions by someone who is not the current approver', function () {
    $req = ($this->submit)();
    expect(fn () => $this->service->act($req, $this->mgrUser, Act::APPROVE))
        ->toThrow(fn (DomainError $e) => expect($e->status)->toBe(403));
    expect(fn () => $this->service->act($req, $this->stafUser, Act::APPROVE))->toThrow(DomainError::class);
});

it('TC-APV-02: a second approval of the same step gets 409', function () {
    $req = $this->service->act(($this->submit)(), $this->kasiUser, Act::APPROVE);
    $step = $req->current_step_sequence;

    $this->service->act($req, $this->hr1, Act::APPROVE, expectedStep: $step);
    expect(fn () => $this->service->act($req, $this->hr2, Act::APPROVE, expectedStep: $step))
        ->toThrow(fn (DomainError $e) => expect($e->status)->toBe(409));
    expect(ApprovalAction::query()->where('action', 'APPROVE')->count())->toBe(2);
});

it('TC-APV-03: a vacant superior position climbs to the next holder', function () {
    $this->kasiUser->employee->assignments()->update(['effective_to' => now()->subDay()]);
    expect(($this->submit)()->current_approver_id)->toBe($this->mgrUser->id);
});

it('TC-APV-04: requester who is PLT of the superior position is skipped upward', function () {
    $this->kasiUser->employee->assignments()->update(['effective_to' => now()->subDay()]);
    [$kasiPltUser, $kasiPlt] = ($this->person)('staf');
    EmployeeAssignment::factory()->create(['employee_id' => $kasiPlt->id, 'position_id' => $this->pos['kasi']->id, 'type' => 'PLT', 'is_primary' => false]);

    expect(($this->submit)(1, $kasiPlt)->current_approver_id)->toBe($this->mgrUser->id);
});

it('never lets the requester act on a role step even with the role', function () {
    [$hrStafUser, $hrStaf] = ($this->person)('staf', 'hr_admin');
    $req = $this->service->act(($this->submit)(1, $hrStaf), $this->kasiUser, Act::APPROVE);

    expect($this->service->canAct($req, $hrStafUser))->toBeFalse()
        ->and($this->service->canAct($req, $this->hr1))->toBeTrue()
        ->and($this->service->inboxQuery($hrStafUser)->count())->toBe(0);
});

it('requires a note to reject or return, and rejects', function () {
    $req = ($this->submit)();
    expect(fn () => $this->service->act($req, $this->kasiUser, Act::REJECT, ' '))
        ->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('APPROVAL_NOTE_REQUIRED'));

    $req = $this->service->act($req, $this->kasiUser, Act::REJECT, 'Tim sedang kurang orang');
    expect($req->status)->toBe(Status::REJECTED)->and($req->approvable->fresh()->hooks)->toBe(['rejected']);
});

it('returns for revision and restarts from the first step on resubmit', function () {
    $req = $this->service->act(($this->submit)(), $this->kasiUser, Act::APPROVE);
    $req = $this->service->act($req, $this->hr1, Act::RETURN, 'Lampiran kurang');
    expect($req->status)->toBe(Status::RETURNED)->and($req->current_approver_id)->toBeNull();

    $req = $this->service->resubmit($req, $this->stafUser);
    expect($req->status)->toBe(Status::PENDING)->and($req->current_approver_id)->toBe($this->kasiUser->id);
    expect(fn () => $this->service->resubmit($req, $this->stafUser))->toThrow(fn (DomainError $e) => expect($e->status)->toBe(409));
});

it('cancels a pending request directly', function () {
    $req = $this->service->cancel(($this->submit)(), $this->stafUser);
    expect($req->status)->toBe(Status::CANCELLED)->and($req->approvable->fresh()->hooks)->toBe(['cancelled']);
    expect(fn () => $this->service->cancel($req, $this->kasiUser))->toThrow(DomainError::class);
});

it('routes cancellation of an approved request through the flow again', function () {
    $req = ($this->submit)();
    $req = $this->service->act($this->service->act($req, $this->kasiUser, Act::APPROVE), $this->hr1, Act::APPROVE);

    $req = $this->service->cancel($req, $this->stafUser, 'Batal berangkat');
    expect($req->status)->toBe(Status::CANCEL_PENDING)->and($req->current_approver_id)->toBe($this->kasiUser->id);

    // pembatalan ditolak → tetap APPROVED, onApproved tidak dipanggil ulang
    $rejected = $this->service->act($req, $this->kasiUser, Act::REJECT, 'Tidak bisa dibatalkan');
    expect($rejected->status)->toBe(Status::APPROVED)->and($rejected->approvable->fresh()->hooks)->toBe(['approved']);

    $req = $this->service->cancel($rejected, $this->stafUser);
    $req = $this->service->act($this->service->act($req, $this->kasiUser, Act::APPROVE), $this->hr1, Act::APPROVE);
    expect($req->status)->toBe(Status::CANCELLED)->and($req->approvable->fresh()->hooks)->toBe(['approved', 'cancelled']);
});

it('lets an active delegatee act and records on_behalf_of', function () {
    $delegatee = userWithRole('manager');
    ApprovalDelegation::query()->create(['delegator_id' => $this->kasiUser->id, 'delegatee_id' => $delegatee->id,
        'start_date' => today()->subDay(), 'end_date' => today()->addDay()]);

    $req = ($this->submit)();
    expect($this->service->inboxQuery($delegatee)->pluck('id')->all())->toBe([$req->id]);

    $this->service->act($req, $delegatee, Act::APPROVE);
    $action = ApprovalAction::query()->where('action', 'APPROVE')->first();
    expect($action->actor_id)->toBe($delegatee->id)->and($action->on_behalf_of_id)->toBe($this->kasiUser->id);
});

it('ignores expired delegations and delegations for other request types', function () {
    $delegatee = userWithRole('manager');
    ApprovalDelegation::query()->create(['delegator_id' => $this->kasiUser->id, 'delegatee_id' => $delegatee->id,
        'start_date' => today()->subDays(5), 'end_date' => today()->subDay()]);
    ApprovalDelegation::query()->create(['delegator_id' => $this->kasiUser->id, 'delegatee_id' => $delegatee->id,
        'request_type' => 'OVERTIME', 'start_date' => today(), 'end_date' => today()]);

    $req = ($this->submit)();
    expect($this->service->canAct($req, $delegatee))->toBeFalse()
        ->and($this->service->inboxQuery($delegatee)->count())->toBe(0);
});

it('shows pending items in the right inboxes and notifies approvers in-app', function () {
    $req = ($this->submit)();
    expect($this->service->inboxQuery($this->kasiUser)->pluck('id')->all())->toBe([$req->id])
        ->and($this->service->inboxQuery($this->hr1)->count())->toBe(0)
        ->and($this->kasiUser->notifications()->count())->toBe(1);

    $this->service->act($req, $this->kasiUser, Act::APPROVE);
    expect($this->service->inboxQuery($this->hr1)->count())->toBe(1)
        ->and($this->hr2->notifications()->count())->toBe(1);
});

it('skips the superior step for the top of the hierarchy', function () {
    [, $top] = ($this->person)('mgr'); // mgr position has no parent
    $this->mgrUser->employee->assignments()->update(['effective_to' => now()->subDay()]);
    expect(($this->submit)(1, $top)->current_role)->toBe('hr_admin');
});

it('fails clearly when no active flow exists or the request is submitted twice', function () {
    $dummy = DummyApprovable::query()->create(['employee_id' => $this->staf->id]);
    $this->service->start($dummy, $this->stafUser);
    expect(fn () => $this->service->start($dummy, $this->stafUser))->toThrow(fn (DomainError $e) => expect($e->status)->toBe(409));

    ApprovalFlow::query()->update(['is_active' => false]);
    expect(fn () => ($this->submit)())->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('APPROVAL_FLOW_NOT_FOUND'));
});

it('keeps approval actions append-only', function () {
    ($this->submit)();
    $action = ApprovalAction::query()->first();
    expect(fn () => $action->update(['note' => 'x']))->toThrow(LogicException::class)
        ->and(fn () => $action->delete())->toThrow(LogicException::class);
});

it('supports any/all conditions', function () {
    ApprovalFlow::query()->first()->steps()->where('sequence', 2)->update(['condition' => json_encode(['any' => [
        ['field' => 'days', 'op' => '>', 'value' => 10], ['field' => 'days', 'op' => 'in', 'value' => [3, 4]],
    ]])]);
    $req = $this->service->act(($this->submit)(3), $this->kasiUser, Act::APPROVE);
    expect($req->current_step_sequence)->toBe(2);
});
