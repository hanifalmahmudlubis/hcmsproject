<?php

use App\Domain\Approval\Enums\ApprovalActionType;
use App\Domain\Approval\Models\ApprovalAction;
use App\Domain\Approval\Models\ApprovalDelegation;
use App\Domain\Approval\Models\ApprovalFlow;
use App\Domain\Approval\Models\ApprovalFlowStep;
use App\Domain\Approval\Models\ApprovalRequest;
use Database\Seeders\ApprovalFlowSeeder;
use Illuminate\Database\QueryException;
use Laravel\Sanctum\Sanctum;

dataset('open approval pages', ['/approvals', '/approvals/abc', '/approval-delegations']);
dataset('flow pages', ['/settings/approval-flows', '/settings/approval-flows/LEAVE']);

it('opens approval pages for any employee', function (string $url) {
    $this->actingAs(userWithRole())->get($url)->assertOk();
})->with('open approval pages');

it('opens flow settings only with approval.flow.manage', function (string $url) {
    $this->actingAs(userWithRole('super_admin'))->get($url)->assertOk();
    $this->actingAs(userWithRole())->get($url)->assertForbidden();
})->with('flow pages');

it('returns 501 for approval api stubs', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole());

    $this->json($method, "/api/v1$uri")->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with([
    ['GET', '/approvals/inbox'],
    ['GET', '/approvals/abc'],
    ['POST', '/approvals/abc/approve'],
    ['POST', '/approvals/abc/reject'],
    ['POST', '/approvals/abc/return'],
    ['GET', '/approval-delegations'],
    ['POST', '/approval-delegations'],
    ['DELETE', '/approval-delegations/abc'],
]);

it('guards approval-flow api with approval.flow.manage', function (string $method) {
    Sanctum::actingAs(userWithRole());
    $this->json($method, '/api/v1/approval-flows/LEAVE')->assertForbidden();

    Sanctum::actingAs(userWithRole('super_admin'));
    $this->json($method, '/api/v1/approval-flows/LEAVE')->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with(['GET', 'PUT']);

it('creates approval models from factories', function () {
    ApprovalFlowStep::factory()->create();
    ApprovalDelegation::factory()->create();
    $action = ApprovalAction::factory()->create();

    expect(ApprovalRequest::count())->toBe(1)
        ->and($action->approvalRequest->approvable)->not->toBeNull();
});

it('keeps approval actions append-only and requires a note on reject', function () {
    $action = ApprovalAction::factory()->create();

    expect(fn () => $action->update(['note' => 'x']))->toThrow(LogicException::class)
        ->and(fn () => $action->delete())->toThrow(LogicException::class)
        ->and(fn () => ApprovalAction::factory()->create(['action' => ApprovalActionType::REJECT, 'note' => ' ']))
        ->toThrow(QueryException::class);
});

it('seeds default flows idempotently', function () {
    (new ApprovalFlowSeeder)->run();
    (new ApprovalFlowSeeder)->run();

    expect(ApprovalFlow::count())->toBe(7)
        ->and(ApprovalFlow::where('request_type', 'LEAVE')->first()->steps->pluck('name')->all())
        ->toBe(['Atasan langsung', 'BOD-2', 'HRD']);
});
