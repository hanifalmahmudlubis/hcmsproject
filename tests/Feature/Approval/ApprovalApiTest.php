<?php

use App\Domain\Approval\Enums\ApprovalStatus;
use App\Domain\Approval\Models\ApprovalDelegation;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/ApprovalWorld.php';

beforeEach(function () {
    $this->w = approvalWorld();
    $this->req = ($this->w->submit)(3);
    $this->url = '/api/v1/approvals/'.$this->req->public_id;
});

it('lists the inbox of the current approver with step and requester', function () {
    Sanctum::actingAs($this->w->kasi);

    $this->getJson('/api/v1/approvals/inbox')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $this->req->public_id)
        ->assertJsonPath('data.0.type', 'LEAVE')
        ->assertJsonPath('data.0.current_step.name', 'Atasan')
        ->assertJsonPath('data.0.requester.name', $this->w->staf->full_name)
        ->assertJsonStructure(['meta' => ['total'], 'links'])
        ->assertJsonMissingPath('data.0.actions');

    $this->getJson('/api/v1/approvals/inbox?type=OVERTIME')->assertOk()->assertJsonCount(0, 'data');

    Sanctum::actingAs($this->w->mgr);
    $this->getJson('/api/v1/approvals/inbox')->assertOk()->assertJsonCount(0, 'data');
});

it('shows detail with approvable summary and timeline to participants', function () {
    Sanctum::actingAs($this->w->kasi);
    $this->getJson($this->url)->assertOk()
        ->assertJsonPath('data.approvable.context.days', 3)
        ->assertJsonPath('data.approvable.requester_name', $this->w->staf->full_name)
        ->assertJsonPath('data.can_act', true)
        ->assertJsonPath('data.actions.0.action', 'SUBMIT')
        ->assertJsonMissingPath('data.approvable_id');

    Sanctum::actingAs($this->w->staf->user); // pemohon
    $this->getJson($this->url)->assertOk()->assertJsonPath('data.can_act', false);
});

it('IDOR: returns 404 to employees who are not participants', function () {
    Sanctum::actingAs($this->w->other);
    $this->getJson($this->url)->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
    $this->postJson("$this->url/approve")->assertNotFound();

    Sanctum::actingAs($this->w->mgr); // atasan level-2, belum gilirannya
    $this->getJson($this->url)->assertNotFound();

    Sanctum::actingAs($this->w->kasi);
    $this->getJson('/api/v1/approvals/not-a-uuid')->assertNotFound();
    $this->getJson('/api/v1/approvals/'.fake()->uuid())->assertNotFound();
});

it('approves through the chain and keeps visibility for past actors', function () {
    Sanctum::actingAs($this->w->kasi);
    $this->postJson("$this->url/approve", ['step' => 1])->assertOk()
        ->assertJsonPath('data.current_step.sequence', 3)->assertJsonPath('data.can_act', false);

    Sanctum::actingAs($this->w->hr);
    $this->postJson("$this->url/approve", ['note' => 'ok', 'step' => 3])->assertOk()->assertJsonPath('data.status', 'APPROVED');

    Sanctum::actingAs($this->w->kasi);
    $this->getJson($this->url)->assertOk()->assertJsonCount(3, 'data.actions');
});

it('returns 409 on double submit of the same step', function () {
    Sanctum::actingAs($this->w->kasi);
    $this->postJson("$this->url/approve", ['step' => 1])->assertOk();
    $this->postJson("$this->url/approve", ['step' => 1])->assertStatus(409)->assertJsonPath('error.code', 'APPROVAL_ALREADY_PROCESSED');
});

it('returns 409 when the step in the body is stale', function () {
    Sanctum::actingAs($this->w->kasi);
    $this->postJson("$this->url/approve", ['step' => 2])->assertStatus(409);
    expect($this->req->fresh()->current_step_sequence)->toBe(1);
});

it('returns 403 to participants who may view but not act', function () {
    Sanctum::actingAs($this->w->staf->user); // pemohon tidak boleh approve sendiri
    $this->postJson("$this->url/approve")->assertForbidden()->assertJsonPath('error.code', 'APPROVAL_NOT_ALLOWED');

    Sanctum::actingAs($this->w->kasi);
    $this->postJson("$this->url/approve")->assertOk();
    $this->postJson("$this->url/reject", ['note' => 'x'])->assertForbidden(); // tanpa step: sudah bukan gilirannya
});

it('requires a note to reject or return (422)', function (string $action) {
    Sanctum::actingAs($this->w->kasi);
    $this->postJson("$this->url/$action", ['step' => 1])->assertUnprocessable()->assertJsonValidationErrors('note', 'error.details');
    $this->postJson("$this->url/approve", ['step' => 'x'])->assertUnprocessable();
})->with(['reject', 'return']);

it('rejects with a note', function () {
    Sanctum::actingAs($this->w->kasi);
    $this->postJson("$this->url/reject", ['note' => 'Tidak sesuai', 'step' => 1])->assertOk()->assertJsonPath('data.status', 'REJECTED');
});

it('lets the requester resubmit a returned request and cancel it', function () {
    Sanctum::actingAs($this->w->kasi);
    $this->postJson("$this->url/return", ['note' => 'Lengkapi', 'step' => 1])->assertOk()->assertJsonPath('data.status', 'RETURNED');
    $this->postJson("$this->url/resubmit")->assertForbidden();

    Sanctum::actingAs($this->w->staf->user);
    $this->postJson("$this->url/resubmit")->assertOk()->assertJsonPath('data.status', 'PENDING');
    $this->postJson("$this->url/resubmit")->assertStatus(409);
    $this->postJson("$this->url/cancel", ['note' => 'Tidak jadi'])->assertOk()->assertJsonPath('data.status', 'CANCELLED');
    expect($this->req->fresh()->status)->toBe(ApprovalStatus::CANCELLED);
});

it('lets an active delegatee see and act on behalf of the approver', function () {
    $delegatee = userWithRole();
    ApprovalDelegation::query()->create(['delegator_id' => $this->w->kasi->id, 'delegatee_id' => $delegatee->id,
        'start_date' => today(), 'end_date' => today()->addDay()]);

    Sanctum::actingAs($delegatee);
    $this->getJson('/api/v1/approvals/inbox')->assertJsonCount(1, 'data');
    $this->postJson("$this->url/approve", ['step' => 1])->assertOk()
        ->assertJsonPath('data.actions.1.on_behalf_of_name', $this->w->kasi->name);
});
