<?php

use App\Domain\Approval\Models\ApprovalFlow;
use App\Domain\Approval\Models\ApprovalFlowStep;
use Database\Seeders\ApprovalFlowSeeder;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->admin = userWithRole('super_admin');
    (new ApprovalFlowSeeder)->run();
    $this->steps = [
        ['sequence' => 1, 'name' => 'Atasan', 'approver_type' => 'DIRECT_SUPERIOR'],
        ['sequence' => 2, 'name' => 'BOD-1', 'approver_type' => 'SUPERIOR_AT_LEVEL', 'approver_value' => '1',
            'condition' => ['any' => [['field' => 'days', 'op' => '>=', 'value' => 10], ['all' => [['field' => 'type', 'op' => 'in', 'value' => ['A', 'B']]]]]]],
        ['sequence' => 3, 'name' => 'HRD', 'approver_type' => 'ROLE', 'approver_value' => 'hr_admin', 'sla_hours' => 24],
    ];
});

it('shows and replaces flow steps via api with audit log', function () {
    Sanctum::actingAs($this->admin);
    $this->getJson('/api/v1/approval-flows/LEAVE')->assertOk()->assertJsonCount(3, 'data.steps')->assertJsonPath('data.steps.0.name', 'Atasan langsung');

    $this->putJson('/api/v1/approval-flows/LEAVE', ['steps' => $this->steps])->assertOk()
        ->assertJsonCount(3, 'data.steps')->assertJsonPath('data.steps.1.condition.any.0.op', '>=')->assertJsonPath('data.steps.2.sla_hours', 24);

    $flow = ApprovalFlow::query()->where('request_type', 'LEAVE')->sole();
    expect($flow->steps()->pluck('name')->all())->toBe(['Atasan', 'BOD-1', 'HRD'])
        ->and(ApprovalFlowStep::query()->count())->toBeGreaterThan(3) // flow lain tidak tersentuh
        ->and(Activity::query()->where('event', 'flow_updated')->where('causer_id', $this->admin->id)->exists())->toBeTrue();
});

it('stores USER approvers by id but exposes the public id', function () {
    $approver = userWithRole();
    Sanctum::actingAs($this->admin);
    $this->putJson('/api/v1/approval-flows/PERMISSION', ['steps' => [['sequence' => 1, 'name' => 'Khusus', 'approver_type' => 'USER', 'approver_value' => $approver->public_id]]])
        ->assertOk()->assertJsonPath('data.steps.0.approver_value', $approver->public_id);

    expect(ApprovalFlow::query()->where('request_type', 'PERMISSION')->sole()->steps()->value('approver_value'))->toBe((string) $approver->id);
});

it('forbids users without approval.flow.manage and 404s unknown types', function () {
    Sanctum::actingAs(userWithRole('hr_admin'));
    $this->getJson('/api/v1/approval-flows/LEAVE')->assertForbidden();
    $this->putJson('/api/v1/approval-flows/LEAVE', ['steps' => $this->steps])->assertForbidden();

    Sanctum::actingAs($this->admin);
    $this->getJson('/api/v1/approval-flows/FOO')->assertNotFound();
});

it('validates steps and condition JSON (422)', function (array $step, string $field) {
    Sanctum::actingAs($this->admin);
    $this->putJson('/api/v1/approval-flows/LEAVE', ['steps' => [[...['sequence' => 1, 'name' => 'X', 'approver_type' => 'DIRECT_SUPERIOR'], ...$step]]])
        ->assertUnprocessable()->assertJsonValidationErrors("steps.0.$field", 'error.details');

    expect(ApprovalFlow::query()->where('request_type', 'LEAVE')->sole()->steps()->count())->toBe(3); // tidak berubah
})->with([
    'unknown operator' => [['condition' => ['field' => 'days', 'op' => '!=', 'value' => 1]], 'condition'],
    'missing value' => [['condition' => ['field' => 'days', 'op' => '>']], 'condition'],
    'in needs list' => [['condition' => ['field' => 'days', 'op' => 'in', 'value' => 3]], 'condition'],
    'empty any' => [['condition' => ['any' => []]], 'condition'],
    'any mixed with field' => [['condition' => ['any' => [['field' => 'a', 'op' => '>', 'value' => 1]], 'field' => 'x']], 'condition'],
    'nested invalid' => [['condition' => ['all' => [['field' => 'a', 'op' => '>', 'value' => 1], ['field' => 'Bad Field', 'op' => '>', 'value' => 1]]]], 'condition'],
    'bad type' => [['approver_type' => 'BOSS'], 'approver_type'],
    'superior needs no value' => [['approver_value' => '2'], 'approver_value'],
    'level out of range' => [['approver_type' => 'SUPERIOR_AT_LEVEL', 'approver_value' => '9'], 'approver_value'],
    'unknown role' => [['approver_type' => 'ROLE', 'approver_value' => 'nope'], 'approver_value'],
    'unknown user' => [['approver_type' => 'USER', 'approver_value' => 'abc'], 'approver_value'],
    'sla negative' => [['sla_hours' => -1], 'sla_hours'],
]);

it('rejects empty steps and duplicate sequences', function () {
    Sanctum::actingAs($this->admin);
    $this->putJson('/api/v1/approval-flows/LEAVE', ['steps' => []])->assertJsonValidationErrors('steps', 'error.details');
    $this->putJson('/api/v1/approval-flows/LEAVE', ['steps' => [$this->steps[0], [...$this->steps[2], 'sequence' => 1]]])
        ->assertJsonValidationErrors('steps.0.sequence', 'error.details');
});

it('lists and edits flows on the web, condition as JSON text', function () {
    $this->actingAs($this->admin)->get(route('settings.approval-flows.index'))->assertOk()->assertSee('BOD-2')->assertSee(route('settings.approval-flows.edit', 'MPP'), false);
    $this->actingAs($this->admin)->get(route('settings.approval-flows.edit', 'LEAVE'))->assertOk()->assertSee('Atasan langsung');

    $steps = $this->steps;
    $steps[1]['condition'] = json_encode($steps[1]['condition']);
    $steps[0]['condition'] = '';
    $this->actingAs($this->admin)->put(route('settings.approval-flows.update', 'LEAVE'), ['name' => 'Cuti baru', 'steps' => $steps])
        ->assertRedirect(route('settings.approval-flows.edit', 'LEAVE'))->assertSessionHas('status');
    $flow = ApprovalFlow::query()->where('request_type', 'LEAVE')->sole();
    expect($flow->name)->toBe('Cuti baru')->and($flow->steps()->where('sequence', 2)->first()->condition['any'][0]['op'])->toBe('>=');

    $steps[1]['condition'] = '{bukan json';
    $this->actingAs($this->admin)->from(route('settings.approval-flows.edit', 'LEAVE'))
        ->put(route('settings.approval-flows.update', 'LEAVE'), ['steps' => $steps])->assertSessionHasErrors('steps.1.condition');

    $this->actingAs(userWithRole())->put(route('settings.approval-flows.update', 'LEAVE'), ['steps' => $steps])->assertForbidden();
});
