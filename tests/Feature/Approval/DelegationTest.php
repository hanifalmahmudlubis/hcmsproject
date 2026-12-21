<?php

use App\Domain\Approval\Models\ApprovalDelegation;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->me = userWithRole('manager');
    $this->to = userWithRole();
    $this->travelTo('2026-12-21 09:00:00');
    $this->body = fn (array $o = []) => ['delegatee_id' => $this->to->public_id, 'request_type' => 'LEAVE',
        'start_date' => '2026-12-22', 'end_date' => '2026-12-31', ...$o];
});

it('creates and lists delegations via api', function () {
    Sanctum::actingAs($this->me);
    $this->postJson('/api/v1/approval-delegations', ($this->body)())->assertCreated()
        ->assertJsonPath('data.delegatee.id', $this->to->public_id)->assertJsonPath('data.request_type', 'LEAVE')
        ->assertJsonPath('data.can_delete', true)->assertJsonMissingPath('data.delegatee_id');

    $this->getJson('/api/v1/approval-delegations')->assertOk()->assertJsonCount(1, 'data');

    Sanctum::actingAs($this->to); // delegatee juga melihatnya, tapi tidak bisa menghapus
    $this->getJson('/api/v1/approval-delegations')->assertJsonCount(1, 'data')->assertJsonPath('data.0.can_delete', false);
    Sanctum::actingAs(userWithRole());
    $this->getJson('/api/v1/approval-delegations')->assertJsonCount(0, 'data');
});

it('validates delegations (422)', function (array $override, string $field) {
    Sanctum::actingAs($this->me);
    $body = ($this->body)($override);
    if (($body['delegatee_id'] ?? null) === 'SELF') {
        $body['delegatee_id'] = $this->me->public_id;
    }
    $this->postJson('/api/v1/approval-delegations', $body)->assertUnprocessable()->assertJsonValidationErrors($field, 'error.details');
})->with([
    'self' => [['delegatee_id' => 'SELF'], 'delegatee_id'],
    'unknown user' => [['delegatee_id' => '00000000-0000-0000-0000-000000000000'], 'delegatee_id'],
    'not uuid' => [['delegatee_id' => 'abc'], 'delegatee_id'],
    'end before start' => [['end_date' => '2026-12-20'], 'end_date'],
    'start in the past' => [['start_date' => '2026-12-01'], 'start_date'],
    'bad type' => [['request_type' => 'FOO'], 'request_type'],
]);

it('rejects inactive delegatees', function () {
    $this->to->update(['is_active' => false]);
    Sanctum::actingAs($this->me);
    $this->postJson('/api/v1/approval-delegations', ($this->body)())->assertJsonValidationErrors('delegatee_id', 'error.details');
});

it('rejects overlapping delegations for the same delegator and type', function () {
    Sanctum::actingAs($this->me);
    $this->postJson('/api/v1/approval-delegations', ($this->body)())->assertCreated();

    $this->postJson('/api/v1/approval-delegations', ($this->body)(['start_date' => '2026-12-30', 'end_date' => '2027-01-05']))
        ->assertUnprocessable()->assertJsonValidationErrors('start_date', 'error.details');
    $this->postJson('/api/v1/approval-delegations', ($this->body)(['request_type' => null]))->assertUnprocessable(); // semua jenis ∩ LEAVE

    $this->postJson('/api/v1/approval-delegations', ($this->body)(['request_type' => 'OVERTIME']))->assertCreated();
    $this->postJson('/api/v1/approval-delegations', ($this->body)(['start_date' => '2027-01-01', 'end_date' => '2027-01-02']))->assertCreated();
});

it('deletes own active delegations; others get 404, past ones 403', function () {
    $mine = ApprovalDelegation::query()->create(['delegator_id' => $this->me->id, 'delegatee_id' => $this->to->id, 'start_date' => '2026-12-20', 'end_date' => '2026-12-22']);
    $past = ApprovalDelegation::query()->create(['delegator_id' => $this->me->id, 'delegatee_id' => $this->to->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-05']);

    Sanctum::actingAs(userWithRole());
    $this->deleteJson("/api/v1/approval-delegations/$mine->public_id")->assertNotFound();
    Sanctum::actingAs($this->to);
    $this->deleteJson("/api/v1/approval-delegations/$mine->public_id")->assertForbidden();

    Sanctum::actingAs($this->me);
    $this->deleteJson("/api/v1/approval-delegations/$past->public_id")->assertForbidden();
    $this->deleteJson("/api/v1/approval-delegations/$mine->public_id")->assertNoContent();
    expect(ApprovalDelegation::query()->whereKey($mine->id)->exists())->toBeFalse();
});

it('manages delegations from the web page with user search', function () {
    $this->actingAs($this->me)->get(route('approval-delegations.index', ['q' => $this->to->email]))->assertOk()
        ->assertSee($this->to->public_id)->assertDontSee('value="'.$this->me->public_id.'"', false);

    $this->actingAs($this->me)->post(route('approval-delegations.store'), ($this->body)())
        ->assertRedirect(route('approval-delegations.index'))->assertSessionHas('status');
    $this->actingAs($this->me)->from(route('approval-delegations.index'))->post(route('approval-delegations.store'), ($this->body)())
        ->assertSessionHasErrors('start_date');

    $d = ApprovalDelegation::query()->firstOrFail();
    $this->actingAs($this->me)->get(route('approval-delegations.index'))->assertSee($this->to->name);
    $this->actingAs($this->me)->delete(route('approval-delegations.destroy', $d))->assertRedirect(route('approval-delegations.index'));
    expect(ApprovalDelegation::count())->toBe(0)
        ->and(User::count())->toBeGreaterThan(1);
});
