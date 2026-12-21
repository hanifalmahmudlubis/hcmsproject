<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Models\Position;

beforeEach(function () {
    $mgrPos = Position::factory()->structural(2)->create();
    $kasiPos = Position::factory()->structural(4)->reportsTo($mgrPos)->create();
    $stafPos = Position::factory()->reportsTo($kasiPos)->create();
    $otherPos = Position::factory()->structural(2)->create();

    $make = function (Position $pos, string ...$roles) {
        $user = userWithRole(...$roles);
        $emp = Employee::factory()->withUser($user)->create();
        EmployeeAssignment::factory()->create(['employee_id' => $emp->id, 'position_id' => $pos->id]);

        return [$user, $emp];
    };

    [$this->mgrUser, $this->mgr] = $make($mgrPos, 'manager');
    [$this->kasiUser, $this->kasi] = $make($kasiPos, 'manager');
    [$this->stafUser, $this->staf] = $make($stafPos);
    [, $this->other] = $make($otherPos, 'manager');
});

it('lets an employee see only themself', function () {
    expect(Employee::visibleTo($this->stafUser)->pluck('id')->all())->toBe([$this->staf->id]);
});

it('lets a manager see themself and all subordinates recursively', function () {
    expect(Employee::visibleTo($this->mgrUser)->pluck('id')->sort()->values()->all())
        ->toBe(collect([$this->mgr->id, $this->kasi->id, $this->staf->id])->sort()->values()->all());
});

it('does not leak other units or superiors', function () {
    $ids = Employee::visibleTo($this->kasiUser)->pluck('id');
    expect($ids)->not->toContain($this->mgr->id)->not->toContain($this->other->id)->toContain($this->staf->id);
});

it('lets HR admin see everyone', function () {
    expect(Employee::visibleTo(userWithRole('hr_admin'))->count())->toBe(4);
});

it('excludes subordinates whose assignment has ended', function () {
    $this->staf->assignments()->update(['effective_to' => now()->subDay()->toDateString()]);
    expect(Employee::visibleTo($this->mgrUser)->pluck('id'))->not->toContain($this->staf->id);
});
