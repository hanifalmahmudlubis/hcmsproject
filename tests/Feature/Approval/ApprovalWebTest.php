<?php

use App\Domain\Approval\Enums\ApprovalStatus;

require_once __DIR__.'/ApprovalWorld.php';

beforeEach(function () {
    $this->w = approvalWorld();
    $this->req = ($this->w->submit)(2);
    $this->show = route('approvals.show', $this->req);
});

it('lists pending requests in the inbox with requester, type and step', function () {
    $this->actingAs($this->w->kasi)->get(route('approvals.inbox'))->assertOk()
        ->assertSee($this->w->staf->full_name)->assertSee('Atasan')->assertSee($this->show, false);

    $this->actingAs($this->w->other)->get(route('approvals.inbox'))->assertOk()->assertDontSee($this->w->staf->full_name);
});

it('shows the action form with the current step only to the approver', function () {
    $this->actingAs($this->w->kasi)->get($this->show)->assertOk()
        ->assertSee('name="step" value="1"', false)->assertSee(route('approvals.reject', $this->req), false);

    $this->actingAs($this->w->staf->user)->get($this->show)->assertOk()
        ->assertDontSee(route('approvals.approve', $this->req), false)->assertSee(route('approvals.cancel', $this->req), false);
});

it('IDOR: returns 404 to non-participants', function () {
    $this->actingAs($this->w->other)->get($this->show)->assertNotFound();
    $this->actingAs($this->w->other)->post(route('approvals.approve', $this->req))->assertNotFound();
    $this->actingAs($this->w->kasi)->get('/approvals/not-a-uuid')->assertNotFound();
});

it('approves and redirects to the inbox; a double submit shows an error', function () {
    $this->actingAs($this->w->kasi)->post(route('approvals.approve', $this->req), ['step' => 1])
        ->assertRedirect(route('approvals.inbox'))->assertSessionHas('status');
    expect($this->req->fresh()->current_step_sequence)->toBe(3);

    $this->actingAs($this->w->kasi)->post(route('approvals.approve', $this->req), ['step' => 1])
        ->assertRedirect($this->show)->assertSessionHasErrors('action');
});

it('requires a note to reject', function () {
    $this->actingAs($this->w->kasi)->from($this->show)->post(route('approvals.reject', $this->req), ['step' => 1])
        ->assertRedirect($this->show)->assertSessionHasErrors('note');

    $this->actingAs($this->w->kasi)->post(route('approvals.reject', $this->req), ['step' => 1, 'note' => 'Tidak sesuai']);
    expect($this->req->fresh()->status)->toBe(ApprovalStatus::REJECTED);
});

it('returns, then lets the requester resubmit', function () {
    $this->actingAs($this->w->kasi)->post(route('approvals.return', $this->req), ['step' => 1, 'note' => 'Lengkapi']);
    $this->actingAs($this->w->staf->user)->get($this->show)->assertSee(route('approvals.resubmit', $this->req), false);

    $this->actingAs($this->w->staf->user)->post(route('approvals.resubmit', $this->req))->assertRedirect($this->show)->assertSessionHas('status');
    expect($this->req->fresh()->status)->toBe(ApprovalStatus::PENDING);
});

it('lists and marks notifications as read, scoped to the owner', function () {
    $notification = $this->w->kasi->notifications()->first();

    $this->actingAs($this->w->kasi)->get(route('notifications.index'))->assertOk()->assertSee($this->show, false);
    $this->actingAs($this->w->other)->post(route('notifications.read', $notification->id))->assertNotFound();
    $this->actingAs($this->w->kasi)->post(route('notifications.read', $notification->id))->assertRedirect();
    expect($notification->fresh()->read_at)->not->toBeNull();

    $this->actingAs($this->w->staf->user)->post(route('notifications.read-all'))->assertRedirect(route('notifications.index'));
});
