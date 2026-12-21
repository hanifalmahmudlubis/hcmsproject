<?php

use App\Domain\Approval\Enums\ApprovalActionType as Act;
use App\Domain\Approval\Enums\ApprovalStatus;
use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Models\WorkLocation;
use App\Domain\Attendance\Models\WorkSchedule;
use App\Domain\Attendance\Services\DailyStatusCalculator;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Models\Position;
use App\Domain\Overtime\Actions\SubmitOvertimeRequest;
use App\Domain\Overtime\Enums\OvertimeRequestStatus;
use App\Support\Exceptions\DomainError;
use Carbon\CarbonImmutable;
use Database\Seeders\ApprovalFlowSeeder;

beforeEach(function () {
    $this->seed(ApprovalFlowSeeder::class); // OVERTIME: atasan langsung; + BOD-2 bila libur atau > 3 jam
    CarbonImmutable::setTestNow('2026-12-21 02:00:00'); // Senin 09:00 WIB

    $bod2 = Position::factory()->structural(2)->create();
    $kasi = Position::factory()->structural(4)->reportsTo($bod2)->create();
    $staf = Position::factory()->reportsTo($kasi)->create();
    $make = function (Position $pos, string ...$roles) {
        $user = userWithRole(...$roles);
        $emp = Employee::factory()->withUser($user)->create();
        EmployeeAssignment::factory()->create(['employee_id' => $emp->id, 'position_id' => $pos->id]);

        return [$user, $emp];
    };
    [$this->bod2] = $make($bod2, 'bod');
    [$this->kasi] = $make($kasi, 'manager');
    [$this->user, $this->employee] = $make($staf);
    $this->stafPos = $staf;
    $this->employee->update([
        'work_location_id' => WorkLocation::factory()->create(['timezone' => 'Asia/Jakarta'])->id,
        'work_schedule_id' => WorkSchedule::factory()->create(['start_time' => '07:30', 'end_time' => '16:30', 'work_days' => [1, 2, 3, 4, 5]])->id,
    ]);
    $this->submit = fn (array $over = []) => app(SubmitOvertimeRequest::class)->handle($this->employee->fresh(), $this->user, $over + [
        'date' => '2026-12-21', 'start_time' => '16:30', 'end_time' => '19:30', 'reason' => 'Closing laporan',
    ]);
    $this->approvals = app(ApprovalService::class);
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('E2E #4: 3h plan → atasan approves (1 level) → late check-out → actual = intersection, capped at plan', function () {
    $ot = ($this->submit)();
    expect($ot->is_holiday)->toBeFalse()->and($ot->planned_start->toIso8601String())->toBe('2026-12-21T09:30:00+00:00');

    $req = $this->approvals->act($ot->approvalRequest, $this->kasi, Act::APPROVE);
    expect($req->status)->toBe(ApprovalStatus::APPROVED)->and($ot->fresh()->actual_minutes)->toBeNull();

    Attendance::factory()->create(['employee_id' => $this->employee->id, 'date' => '2026-12-21',
        'check_in_at' => '2026-12-21 00:25:00+00', 'check_out_at' => null]);
    CarbonImmutable::setTestNow('2026-12-21 13:00:00'); // 20:00 WIB, lewat rencana 19:30
    app(DailyStatusCalculator::class)->recompute(
        $this->employee->fresh(), '2026-12-21',
        tap(Attendance::query()->sole())->update(['check_out_at' => '2026-12-21 13:00:00+00']),
    );

    expect($ot->fresh()->actual_minutes)->toBe(180); // dibatasi rencana
});

it('counts only the overlap when the employee leaves before the plan ends', function () {
    $ot = ($this->submit)();
    $this->approvals->act($ot->approvalRequest, $this->kasi, Act::APPROVE);
    $att = Attendance::factory()->create(['employee_id' => $this->employee->id, 'date' => '2026-12-21',
        'check_in_at' => '2026-12-21 00:25:00+00', 'check_out_at' => '2026-12-21 11:00:00+00']); // pulang 18:00 WIB
    app(DailyStatusCalculator::class)->recompute($this->employee->fresh(), '2026-12-21', $att);

    expect($ot->fresh()->actual_minutes)->toBe(90);
});

it('computes actual on approval when attendance is already complete', function () {
    $ot = ($this->submit)();
    Attendance::factory()->create(['employee_id' => $this->employee->id, 'date' => '2026-12-21',
        'check_in_at' => '2026-12-21 00:25:00+00', 'check_out_at' => '2026-12-21 12:00:00+00']); // 19:00 WIB

    $this->approvals->act($ot->approvalRequest, $this->kasi, Act::APPROVE);

    expect($ot->fresh()->status)->toBe(OvertimeRequestStatus::APPROVED)->and($ot->fresh()->actual_minutes)->toBe(150);
});

it('needs BOD-2 as second level for > 3 hours or on a holiday', function (array $over) {
    $ot = ($this->submit)($over);
    $req = $this->approvals->act($ot->approvalRequest, $this->kasi, Act::APPROVE);

    expect($req->status)->toBe(ApprovalStatus::PENDING)->and($req->current_approver_id)->toBe($this->bod2->id);
    expect($this->approvals->act($req, $this->bod2, Act::APPROVE)->status)->toBe(ApprovalStatus::APPROVED);
})->with([
    '4 jam' => [['end_time' => '20:30']],
    'Sabtu' => [['date' => '2026-12-26', 'start_time' => '08:00', 'end_time' => '10:00']],
]);

it('enforces daily and weekly limits from active plans', function () {
    ($this->submit)(['start_time' => '16:30', 'end_time' => '19:30']); // 3 jam

    expect(fn () => ($this->submit)(['start_time' => '19:30', 'end_time' => '21:00']))
        ->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('OVERTIME_DAILY_LIMIT'));

    foreach (['2026-12-22', '2026-12-23', '2026-12-24', '2026-12-25'] as $d) {
        ($this->submit)(['date' => $d, 'start_time' => '16:30', 'end_time' => '20:30']); // 3 + 4×4 = 19 jam > 18
    }
})->throws(DomainError::class, 'minggu');

it('rejects overlap, past dates and non-eligible positions', function () {
    ($this->submit)();

    expect(fn () => ($this->submit)(['start_time' => '18:00', 'end_time' => '19:00']))
        ->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('OVERTIME_OVERLAP'))
        ->and(fn () => ($this->submit)(['date' => '2026-12-18']))
        ->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('OVERTIME_DATE_PAST'));

    $this->stafPos->update(['overtime_eligible' => false]);
    expect(fn () => ($this->submit)(['date' => '2026-12-22']))
        ->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('OVERTIME_NOT_ELIGIBLE'));
});

it('clears actual minutes when an approved overtime is cancelled', function () {
    $ot = ($this->submit)();
    Attendance::factory()->create(['employee_id' => $this->employee->id, 'date' => '2026-12-21',
        'check_in_at' => '2026-12-21 00:25:00+00', 'check_out_at' => '2026-12-21 12:00:00+00']);
    $req = $this->approvals->act($ot->approvalRequest, $this->kasi, Act::APPROVE);
    $req = $this->approvals->cancel($req, $this->user);
    $this->approvals->act($req, $this->kasi, Act::APPROVE);

    expect($ot->fresh()->status)->toBe(OvertimeRequestStatus::CANCELLED)->and($ot->fresh()->actual_minutes)->toBeNull();
});
