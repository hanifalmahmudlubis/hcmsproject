<?php

use App\Domain\Approval\Models\ApprovalFlow;
use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Models\Position;
use Tests\Fixtures\DummyApprovable;

/**
 * Setup bersama test HTTP approval (bukan file test; di-require). Struktur sama dengan ApprovalServiceTest:
 * Manager(BOD-2) → Kasi(BOD-4) → Staf; flow LEAVE: atasan → BOD-2 bila days > 5 → role hr_admin.
 */
function approvalWorld(): object
{
    DummyApprovable::createTable();

    $flow = ApprovalFlow::query()->create(['request_type' => 'LEAVE', 'name' => 'Cuti', 'is_active' => true]);
    $flow->steps()->createMany([
        ['sequence' => 1, 'name' => 'Atasan', 'approver_type' => 'DIRECT_SUPERIOR'],
        ['sequence' => 2, 'name' => 'BOD-2', 'approver_type' => 'SUPERIOR_AT_LEVEL', 'approver_value' => '2', 'condition' => ['field' => 'days', 'op' => '>', 'value' => 5]],
        ['sequence' => 3, 'name' => 'HRD', 'approver_type' => 'ROLE', 'approver_value' => 'hr_admin'],
    ]);

    $mgr = Position::factory()->structural(2)->create();
    $kasi = Position::factory()->structural(4)->reportsTo($mgr)->create();
    $staf = Position::factory()->reportsTo($kasi)->create();

    $person = function (?Position $pos, string ...$roles): Employee {
        $emp = Employee::factory()->withUser(userWithRole(...$roles))->create();
        if ($pos) {
            EmployeeAssignment::factory()->create(['employee_id' => $emp->id, 'position_id' => $pos->id]);
        }

        return $emp;
    };

    $w = (object) [
        'flow' => $flow,
        'mgr' => $person($mgr, 'manager')->user,
        'kasi' => $person($kasi, 'manager')->user,
        'staf' => $person($staf),
        'hr' => $person(null, 'hr_admin')->user,
        'other' => $person(null)->user, // karyawan lain, bukan partisipan
    ];
    $w->submit = fn (int $days = 1): ApprovalRequest => app(ApprovalService::class)->start(
        DummyApprovable::query()->create(['employee_id' => $w->staf->id, 'days' => $days]), $w->staf->user,
    );

    return $w;
}
