<?php

use App\Domain\Approval\Enums\ApprovalActionType as Act;
use App\Domain\Approval\Enums\ApprovalStatus;
use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Models\Holiday;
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
    $this->submit = fn (string $from, string $to, ?LeaveType $type = null) => app(SubmitLeaveRequest::class)->handle(
        $this->employee, $this->user, ['leave_type_id' => ($type ?? $this->annual)->id, 'start_date' => $from, 'end_date' => $to, 'reason' => 'Keperluan keluarga'],
    );
    $this->balance = fn () => LeaveBalance::query()->where('employee_id', $this->employee->id)->where('year', 2026)->sole();
    $this->approvals = app(ApprovalService::class);
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('E2E #2: 3-day leave → atasan → HR approve → balance −3, attendance CUTI', function () {
    $leave = ($this->submit)('2026-12-22', '2026-12-24');
    expect($leave->days)->toBe(3)->and(($this->balance)()->reserved)->toBe(3);

    $req = $leave->approvalRequest;
    expect($req->current_approver_id)->toBe($this->team['kasi'][0]->id);
    $req = $this->approvals->act($req, $this->team['kasi'][0], Act::APPROVE);
    $req = $this->approvals->act($req, $this->team['hr'][0], Act::APPROVE);

    $balance = ($this->balance)();
    expect($req->status)->toBe(ApprovalStatus::APPROVED)
        ->and($leave->fresh()->status)->toBe(LeaveRequestStatus::APPROVED)
        ->and([$balance->entitled, $balance->used, $balance->reserved])->toBe([12, 3, 0])
        ->and(Attendance::query()->where('employee_id', $this->employee->id)->orderBy('date')->pluck('status')->map->value->all())
        ->toBe(['CUTI', 'CUTI', 'CUTI']);
});

it('E2E #3 + FR-LV-08: atasan rejects → reserve released, requester notified', function () {
    $leave = ($this->submit)('2026-12-22', '2026-12-24');
    expect(app(LeaveBalanceService::class)->available(($this->balance)()))->toBe(9);

    $this->approvals->act($leave->approvalRequest, $this->team['kasi'][0], Act::REJECT, 'Sedang audit');

    expect($leave->fresh()->status)->toBe(LeaveRequestStatus::REJECTED)
        ->and(app(LeaveBalanceService::class)->available(($this->balance)()))->toBe(12)
        ->and($this->user->notifications()->count())->toBeGreaterThan(0);
});

it('TC-LV-01: a national holiday inside the range is not counted', function () {
    Holiday::factory()->create(['date' => '2026-12-23']);

    expect(($this->submit)('2026-12-22', '2026-12-24')->days)->toBe(2);
});

it('TC-LV-02: a second request exceeding the remaining balance fails and reserves nothing', function () {
    ($this->submit)('2026-12-01', '2026-12-11'); // 9 hari kerja → sisa 3
    // Dua request bersamaan diserialisasi oleh lockForUpdate pada baris saldo; di sini disimulasikan berurutan.

    expect(fn () => ($this->submit)('2026-12-14', '2026-12-18'))
        ->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('LEAVE_BALANCE_INSUFFICIENT'));
    expect(($this->balance)()->reserved)->toBe(9);
});

it('rejects overlap, past dates (except SICK), cross-year and weekend-only ranges', function (string $from, string $to, string $code, string $type) {
    ($this->submit)('2026-12-22', '2026-12-24');
    $t = LeaveType::query()->where('code', $type)->sole();

    expect(fn () => ($this->submit)($from, $to, $t))->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe($code));
})->with([
    'overlap' => ['2026-12-24', '2026-12-28', 'LEAVE_OVERLAP', 'ANNUAL'],
    'past' => ['2026-11-23', '2026-11-24', 'LEAVE_DATE_PAST', 'ANNUAL'],
    'cross year' => ['2026-12-31', '2027-01-04', 'LEAVE_CROSS_YEAR', 'ANNUAL'],
    'weekend only' => ['2026-12-05', '2026-12-06', 'LEAVE_NO_WORKDAY', 'ANNUAL'],
    'sick > 2 days without attachment' => ['2026-11-24', '2026-11-26', 'LEAVE_ATTACHMENT_REQUIRED', 'SICK'],
]);

it('allows backdated sick leave and marks attendance SAKIT without touching balance', function () {
    $leave = ($this->submit)('2026-11-26', '2026-11-27', LeaveType::query()->where('code', 'SICK')->sole());
    $req = $this->approvals->act($leave->approvalRequest, $this->team['kasi'][0], Act::APPROVE);
    $this->approvals->act($req, $this->team['hr'][0], Act::APPROVE);

    expect(Attendance::query()->where('employee_id', $this->employee->id)->pluck('status')->map->value->unique()->all())->toBe(['SAKIT'])
        ->and(LeaveBalance::query()->count())->toBe(0);
});

it('gives annual entitlement only from the date 12 months of service is reached', function () {
    $this->employee->update(['join_date' => '2025-12-15']); // eligible 2026-12-15

    expect(fn () => ($this->submit)('2026-12-14', '2026-12-14'))
        ->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('LEAVE_BALANCE_INSUFFICIENT'));
    expect(($this->submit)('2026-12-15', '2026-12-15')->days)->toBe(1)
        ->and(($this->balance)()->entitled)->toBe(12);
});

it('rolls over capped carry-over that expires on the configured date', function () {
    config(['hcms.leave.carry_over_max_days' => 5]);
    $svc = app(LeaveBalanceService::class);
    $prev = LeaveBalance::factory()->create(['employee_id' => $this->employee->id, 'leave_type_id' => $this->annual->id, 'year' => 2026, 'entitled' => 12, 'used' => 4]);

    $next = $svc->rollover($prev, $this->employee, $this->annual);

    expect([$next->year, $next->entitled, $next->carried_over, $next->expires_at->toDateString()])->toBe([2027, 12, 5, '2027-06-30'])
        ->and($svc->available($next, '2027-06-30'))->toBe(17)
        ->and($svc->available($next, '2027-07-01'))->toBe(12)
        ->and($svc->rollover($prev, $this->employee, $this->annual)->is($next))->toBeTrue();
});

it('cancel while PENDING releases the reserve; cancel after APPROVED needs approval and restores used', function () {
    $pending = ($this->submit)('2026-12-01', '2026-12-01');
    $this->approvals->cancel($pending->approvalRequest, $this->user);
    expect($pending->fresh()->status)->toBe(LeaveRequestStatus::CANCELLED)->and(($this->balance)()->reserved)->toBe(0);

    $leave = ($this->submit)('2026-12-22', '2026-12-24');
    $req = $this->approvals->act($leave->approvalRequest, $this->team['kasi'][0], Act::APPROVE);
    $req = $this->approvals->act($req, $this->team['hr'][0], Act::APPROVE);
    $req = $this->approvals->cancel($req, $this->user);
    expect($leave->fresh()->status)->toBe(LeaveRequestStatus::CANCEL_PENDING)->and(($this->balance)()->used)->toBe(3);

    $req = $this->approvals->act($req, $this->team['kasi'][0], Act::APPROVE);
    $this->approvals->act($req, $this->team['hr'][0], Act::APPROVE);

    expect($leave->fresh()->status)->toBe(LeaveRequestStatus::CANCELLED)
        ->and([($this->balance)()->used, ($this->balance)()->reserved])->toBe([0, 0])
        ->and(Attendance::query()->where('employee_id', $this->employee->id)->whereNotNull('status')->count())->toBe(0);
});

it('leave:rollover command creates next-year balances', function () {
    LeaveBalance::factory()->create(['employee_id' => $this->employee->id, 'leave_type_id' => $this->annual->id, 'year' => 2026]);

    $this->artisan('leave:rollover 2026')->assertSuccessful();
    $this->artisan('leave:rollover 2026')->assertSuccessful();

    expect(LeaveBalance::query()->where('year', 2027)->count())->toBe(1);
});
