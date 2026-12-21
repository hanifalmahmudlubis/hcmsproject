<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Models\Position;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

/** FR-AUD-01: aktor, aksi, entitas, before/after (tanpa rahasia), IP, waktu. Regression: IP pemicu belum tercatat. */
it('FR-AUD-01: a sensitive change is audited with actor, event, entity, time and the request IP', function () {
    $pos = Position::factory()->create();
    $emp = Employee::factory()->create();
    EmployeeAssignment::factory()->create(['employee_id' => $emp->id, 'position_id' => $pos->id, 'effective_from' => '2020-01-01']);
    $newPos = Position::factory()->create();
    $hr = userWithRole('hr_admin');
    Sanctum::actingAs($hr);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
        ->postJson("/api/v1/employees/{$emp->public_id}/assignments", ['position' => $newPos->code, 'effective_from' => '2026-03-01'])->assertCreated();

    $log = Activity::query()->where('event', 'employee.assigned')->where('subject_id', $emp->id)->sole();
    expect($log->causer_id)->toBe($hr->id)->and($log->subject_type)->not->toBeNull()
        ->and($log->created_at)->not->toBeNull()
        ->and($log->properties['ip'])->toBe('203.0.113.7');
});

it('FR-AUD-01: the audit log API exposes the IP and still masks secrets', function () {
    $emp = Employee::factory()->create();
    activity()->performedOn($emp)->causedBy(userWithRole('hr_admin'))->event('employee.updated')
        ->withProperties(['ip' => '203.0.113.7', 'nik_ktp' => '3273010101900001'])->log('Karyawan diubah');

    Sanctum::actingAs(userWithRole('super_admin'));
    $this->getJson('/api/v1/audit-logs?event=employee.updated')->assertOk()
        ->assertJsonPath('data.0.properties.ip', '203.0.113.7')->assertJsonPath('data.0.properties.nik_ktp', '****0001');
});
