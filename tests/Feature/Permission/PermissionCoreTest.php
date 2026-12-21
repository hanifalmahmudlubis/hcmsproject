<?php

use App\Domain\Approval\Enums\ApprovalActionType as Act;
use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Models\WorkSchedule;
use App\Domain\Permission\Actions\SubmitPermissionRequest;
use App\Domain\Permission\Enums\PermissionRequestStatus;
use App\Support\Exceptions\DomainError;
use Carbon\CarbonImmutable;
use Database\Seeders\ApprovalFlowSeeder;

require_once __DIR__.'/../Attendance/helpers.php';

beforeEach(function () {
    $this->seed(ApprovalFlowSeeder::class); // PERMISSION: atasan langsung
    CarbonImmutable::setTestNow('2026-12-21 12:00:00'); // Senin 19:00 WIB
    $this->team = attendanceTeam();
    [$this->user, $this->employee] = $this->team['staf'];
    $this->employee->update(['work_schedule_id' => WorkSchedule::factory()->create(['start_time' => '07:30', 'end_time' => '16:30', 'late_tolerance_min' => 10])->id]);
    $this->submit = fn (array $over = []) => app(SubmitPermissionRequest::class)->handle($this->employee, $this->user, $over + [
        'type' => 'PERSONAL', 'date' => '2026-12-21', 'start_time' => '14:00', 'end_time' => '16:30', 'reason' => 'Urusan bank',
    ]);
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('FR-PRM-05: approved permission turns PULANG_CEPAT into HADIR', function () {
    $att = Attendance::factory()->create(['employee_id' => $this->employee->id, 'date' => '2026-12-21',
        'check_in_at' => '2026-12-21 00:25:00+00', 'check_out_at' => '2026-12-21 07:00:00+00', 'status' => 'PULANG_CEPAT']); // 07:25–14:00 WIB

    $permission = ($this->submit)();
    expect($permission->status)->toBe(PermissionRequestStatus::PENDING)
        ->and($permission->approvalRequest->current_approver_id)->toBe($this->team['kasi'][0]->id);

    app(ApprovalService::class)->act($permission->approvalRequest, $this->team['kasi'][0], Act::APPROVE);

    expect($permission->fresh()->status)->toBe(PermissionRequestStatus::APPROVED)
        ->and($att->fresh()->status->value)->toBe('HADIR')
        ->and($att->fresh()->early_leave_minutes)->toBe(150);
});

it('marks a day without check-in as IZIN once approved', function () {
    $permission = ($this->submit)(['date' => '2026-12-18', 'start_time' => '07:30', 'end_time' => '16:30']);
    app(ApprovalService::class)->act($permission->approvalRequest, $this->team['kasi'][0], Act::APPROVE);

    expect(Attendance::query()->where('employee_id', $this->employee->id)->sole()->status->value)->toBe('IZIN');
});

it('rejects overlapping times on the same day and end before start', function () {
    ($this->submit)();

    expect(fn () => ($this->submit)(['start_time' => '15:00', 'end_time' => '17:00']))
        ->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('PERMISSION_OVERLAP'))
        ->and(fn () => ($this->submit)(['start_time' => '10:00', 'end_time' => '09:00']))
        ->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('PERMISSION_TIME_INVALID'));
    expect(($this->submit)(['start_time' => '09:00', 'end_time' => '10:00'])->exists)->toBeTrue(); // tidak beririsan
});
