<?php

use App\Domain\Approval\Enums\ApprovalActionType as Act;
use App\Domain\Approval\Enums\ApprovalStatus;
use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Leave\Actions\SubmitLeaveRequest;
use App\Domain\Leave\Enums\LeaveRequestStatus;
use App\Domain\Leave\Models\LeaveBalance;
use App\Domain\Leave\Models\LeaveType;
use App\Domain\Leave\Services\LeaveBalanceService;
use App\Support\Exceptions\DomainError;
use Carbon\CarbonImmutable;
use Database\Seeders\ApprovalFlowSeeder;
use Database\Seeders\LeaveTypeSeeder;

require_once __DIR__.'/../Attendance/helpers.php';

beforeEach(function () {
    $this->seed([ApprovalFlowSeeder::class, LeaveTypeSeeder::class]);
    CarbonImmutable::setTestNow('2026-11-30 05:00:00'); // Senin
    $this->team = attendanceTeam();
    [$this->user, $this->employee] = $this->team['staf'];
    $this->employee->update(['join_date' => '2020-01-01']);
    $this->annual = LeaveType::query()->where('code', 'ANNUAL')->sole();
    $this->submit = fn (string $from, string $to, ?LeaveType $type = null, array $extra = []) => app(SubmitLeaveRequest::class)->handle(
        $this->employee, $this->user, ['leave_type_id' => ($type ?? $this->annual)->id, 'start_date' => $from, 'end_date' => $to, 'reason' => 'Keperluan keluarga'] + $extra,
    );
    $this->balance = fn (?LeaveType $type = null) => LeaveBalance::query()->where('employee_id', $this->employee->id)
        ->where('leave_type_id', ($type ?? $this->annual)->id)->where('year', 2026)->sole();
    $this->approvals = app(ApprovalService::class);
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('AC FR-LV-08: balance 10, request 3 days → available 7 (reserved 3); rejected → available 10 again', function () {
    $this->annual->update(['annual_quota' => 10]); // saldo 10 (hak naik ke kuota jenis, jadi kuota diset 10)
    $svc = app(LeaveBalanceService::class);

    $leave = ($this->submit)('2026-12-22', '2026-12-24');
    expect(($this->balance)()->reserved)->toBe(3)->and($svc->available(($this->balance)()))->toBe(7);

    $this->approvals->act($leave->approvalRequest, $this->team['kasi'][0], Act::REJECT, 'Tidak bisa');
    expect($svc->available(($this->balance)()))->toBe(10)->and(($this->balance)()->used)->toBe(0);
});

it('FR-LV-02: max days per request is enforced (422 LEAVE_MAX_DAYS)', function () {
    $type = LeaveType::factory()->create(['code' => 'MARRIAGE2', 'max_days_per_request' => 3, 'deducts_balance' => false, 'annual_quota' => null]);

    expect(($this->submit)('2026-12-22', '2026-12-24', $type)->days)->toBe(3);
    expect(fn () => ($this->submit)('2026-12-28', '2026-12-31', $type)) // 4 hari kerja
        ->toThrow(fn (DomainError $e) => expect([$e->errorCode, $e->status])->toBe(['LEAVE_MAX_DAYS', 422]));
});

it('FR-LV-02: a type that does not deduct balance never touches or needs the annual balance', function () {
    $unpaid = LeaveType::query()->where('code', 'UNPAID')->sole();

    $leave = ($this->submit)('2026-12-22', '2026-12-24', $unpaid);
    $req = $this->approvals->act($leave->approvalRequest, $this->team['kasi'][0], Act::APPROVE);
    $req = $this->approvals->act($req, $this->team['hr'][0], Act::APPROVE);

    expect($req->status)->toBe(ApprovalStatus::APPROVED)->and($leave->fresh()->status)->toBe(LeaveRequestStatus::APPROVED)
        ->and(LeaveBalance::query()->where('employee_id', $this->employee->id)->where('leave_type_id', $this->annual->id)->exists())->toBeFalse();
});

it('FR-LV-02: attachment is required only above the configured days (SICK > 2)', function () {
    $sick = LeaveType::query()->where('code', 'SICK')->sole();

    expect(($this->submit)('2026-11-30', '2026-12-01', $sick)->days)->toBe(2); // 2 hari: tanpa lampiran boleh
    expect(fn () => ($this->submit)('2026-12-02', '2026-12-04', $sick)) // 3 hari
        ->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('LEAVE_ATTACHMENT_REQUIRED'));
    expect(($this->submit)('2026-12-07', '2026-12-09', $sick, ['attachment_path' => 'leave-attachments/x.pdf'])->days)->toBe(3);
});

it('FR-LV-07: a rejected cancellation of an APPROVED leave keeps it APPROVED and the balance used', function () {
    $leave = ($this->submit)('2026-12-22', '2026-12-24');
    $req = $this->approvals->act($leave->approvalRequest, $this->team['kasi'][0], Act::APPROVE);
    $req = $this->approvals->act($req, $this->team['hr'][0], Act::APPROVE);

    $req = $this->approvals->cancel($req, $this->user, 'Berubah rencana');
    expect($leave->fresh()->status)->toBe(LeaveRequestStatus::CANCEL_PENDING);

    $this->approvals->act($req, $this->team['kasi'][0], Act::REJECT, 'Sudah dijadwalkan ulang tim');

    $balance = ($this->balance)();
    expect($leave->fresh()->status)->toBe(LeaveRequestStatus::APPROVED)->and([$balance->used, $balance->reserved])->toBe([3, 0]);
});

it('FR-LV-09: requester is notified of every status change and the next approver on submit', function () {
    $leave = ($this->submit)('2026-12-22', '2026-12-24');
    expect($this->team['kasi'][0]->notifications()->count())->toBeGreaterThan(0);

    $before = $this->user->notifications()->count();
    $req = $this->approvals->act($leave->approvalRequest, $this->team['kasi'][0], Act::APPROVE);
    expect($this->team['hr'][0]->notifications()->count())->toBeGreaterThan(0);
    $this->approvals->act($req, $this->team['hr'][0], Act::APPROVE);
    expect($this->user->notifications()->count())->toBeGreaterThan($before);
});
