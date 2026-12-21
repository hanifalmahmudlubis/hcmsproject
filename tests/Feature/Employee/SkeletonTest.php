<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Employee\Models\EmployeeSalary;
use App\Domain\Employee\Models\FamilyMember;
use App\Domain\Organization\Models\Grade;
use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Organization\Models\Position;

it('applies policies: permission checks and own-record view', function () {
    $employee = Employee::factory()->create();
    $plain = userWithRole();

    expect($plain->can('viewAny', Employee::class))->toBeFalse()
        ->and($plain->can('view', $employee))->toBeFalse()
        ->and($plain->can('create', OrgUnit::class))->toBeFalse()
        ->and(userWithRole('hr_admin')->can('update', $employee))->toBeTrue()
        ->and(userWithRole('manager')->can('viewAny', Position::class))->toBeTrue();

    $employee->update(['user_id' => $plain->id]);
    expect($plain->can('view', $employee->fresh()))->toBeTrue();
});

it('creates every model via its factory', function (string $model) {
    expect($model::factory()->create()->exists)->toBeTrue();
})->with([Employee::class, EmployeeAssignment::class, EmployeeSalary::class, FamilyMember::class, Grade::class, OrgUnit::class, Position::class]);
