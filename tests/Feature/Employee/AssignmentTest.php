<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Models\Position;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->mgrPos = Position::factory()->structural(2)->create();
    $this->stafPos = Position::factory()->reportsTo($this->mgrPos)->create();
    $this->kasiPos = Position::factory()->structural(4)->reportsTo($this->mgrPos)->create();
    $this->otherPos = Position::factory()->structural(2)->create();

    $this->mgrUser = userWithRole('manager');
    $this->mgr = Employee::factory()->withUser($this->mgrUser)->create();
    EmployeeAssignment::factory()->create(['employee_id' => $this->mgr->id, 'position_id' => $this->mgrPos->id]);
    $this->stafUser = userWithRole();
    $this->staf = Employee::factory()->withUser($this->stafUser)->create();
    EmployeeAssignment::factory()->create(['employee_id' => $this->staf->id, 'position_id' => $this->stafPos->id]);
    $this->other = Employee::factory()->create();
    EmployeeAssignment::factory()->create(['employee_id' => $this->other->id, 'position_id' => $this->otherPos->id]);

    $this->hr = userWithRole('hr_admin');
    $this->url = "/api/v1/employees/{$this->staf->public_id}/assignments";
});

it('promotes an employee, closing the previous primary assignment and keeping history', function () {
    Sanctum::actingAs($this->hr);

    $this->postJson($this->url, ['position' => $this->kasiPos->code, 'effective_from' => '2026-03-01'])
        ->assertCreated()->assertJsonPath('data.position.code', $this->kasiPos->code)->assertJsonPath('data.effective_to', null);

    $history = $this->staf->assignments()->orderBy('effective_from')->get();
    expect($history)->toHaveCount(2)
        ->and($history[0]->position_id)->toBe($this->stafPos->id)
        ->and($history[0]->effective_to->toDateString())->toBe('2026-02-28')
        ->and($history[1]->position_id)->toBe($this->kasiPos->id)
        ->and(Activity::query()->where('event', 'employee.assigned')->where('subject_id', $this->staf->id)->exists())->toBeTrue();

    // Riwayat tetap terbaca lewat API, terbaru dulu.
    $this->getJson($this->url)->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.position.code', $this->kasiPos->code);
});

it('rejects a DEFINITIF holder on an already filled structural position with 409', function () {
    Sanctum::actingAs($this->hr);

    $this->postJson($this->url, ['position' => $this->otherPos->code, 'effective_from' => '2026-03-01'])
        ->assertStatus(409)->assertJsonPath('error.code', 'POSITION_ALREADY_FILLED');
    expect($this->staf->assignments()->count())->toBe(1)
        ->and($this->staf->assignments()->first()->effective_to)->toBeNull();
});

it('allows a PLT on a filled structural position and a DEFINITIF after the holder left', function () {
    Sanctum::actingAs($this->hr);

    $this->postJson($this->url, ['position' => $this->otherPos->code, 'type' => 'PLT', 'is_primary' => false, 'effective_from' => '2026-03-01'])
        ->assertCreated();

    $this->other->assignments()->update(['effective_to' => '2026-05-31']);
    $this->postJson($this->url, ['position' => $this->otherPos->code, 'effective_from' => '2026-06-01'])->assertCreated();
});

it('rejects an effective date not after the current primary assignment', function () {
    Sanctum::actingAs($this->hr);
    $this->postJson($this->url, ['position' => $this->kasiPos->code, 'effective_from' => '2020-01-01'])
        ->assertStatus(422)->assertJsonPath('error.code', 'ASSIGNMENT_DATE_INVALID');
});

it('validates assignment input', function () {
    Sanctum::actingAs($this->hr);
    $this->postJson($this->url, ['position' => 'NOPE', 'type' => 'X', 'effective_from' => '2026-03-01', 'effective_to' => '2026-01-01'])
        ->assertStatus(422)->assertJsonValidationErrors(['position', 'type', 'effective_to'], 'error.details');
});

it('forbids mutation to managers and employees, and hides out-of-scope employees', function () {
    Sanctum::actingAs($this->mgrUser);
    $this->postJson($this->url, ['position' => $this->kasiPos->code, 'effective_from' => '2026-03-01'])->assertForbidden();
    $this->getJson($this->url)->assertOk();
    $this->getJson("/api/v1/employees/{$this->other->public_id}/assignments")->assertNotFound();

    Sanctum::actingAs($this->stafUser);
    $this->getJson($this->url)->assertOk();
    $this->getJson("/api/v1/employees/{$this->mgr->public_id}/assignments")->assertNotFound();
});
