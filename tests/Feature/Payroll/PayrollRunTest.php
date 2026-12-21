<?php

use App\Domain\Attendance\Models\Attendance;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Employee\Models\EmployeeSalary;
use App\Domain\Employee\Models\FamilyMember;
use App\Domain\Organization\Models\Grade;
use App\Domain\Organization\Models\Position;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Domain\Payroll\Enums\PayrollRunStatus;
use App\Domain\Payroll\Enums\PayrollRunType;
use App\Domain\Payroll\Models\AnnualAllowancePayment;
use App\Domain\Payroll\Models\EmployeeLoan;
use App\Domain\Payroll\Models\PayrollAdjustment;
use App\Domain\Payroll\Models\PayrollComponent;
use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Models\PayrollPeriod;
use App\Domain\Payroll\Services\PayrollRunService;
use App\Support\Exceptions\DomainError;
use Database\Seeders\PayrollComponentSeeder;
use Database\Seeders\PayrollSettingSeeder;
use Spatie\Activitylog\Models\Activity;

/** Integrasi loader + kalkulator + state machine dengan tarif seed. Basis = kasus dasar PayrollCalculatorTest. */
beforeEach(function () {
    $this->seed([PayrollComponentSeeder::class, PayrollSettingSeeder::class]);
    $this->service = app(PayrollRunService::class);
    $this->actor = userWithRole('payroll_officer');
    $this->staff = function (array $over = []): Employee {
        $emp = Employee::factory()->create($over + ['join_date' => '2020-01-01', 'ptkp_status' => 'TK/0', 'work_schedule_id' => null]);
        EmployeeSalary::factory()->create(['employee_id' => $emp->id, 'basic_salary' => 10_000_000, 'effective_from' => '2020-01-01']);
        $pos = Position::factory()->create(['grade_id' => Grade::factory()->create(['tukin_base_amount' => 4_000_000])->id, 'overtime_eligible' => true]);
        EmployeeAssignment::factory()->create(['employee_id' => $emp->id, 'position_id' => $pos->id, 'effective_from' => '2020-01-01']);

        return $emp;
    };
    $this->runFor = function (int $year, int $month, PayrollRunType $type = PayrollRunType::REGULAR) {
        $period = PayrollPeriod::query()->firstWhere(['year' => $year, 'month' => $month])
            ?? $this->service->createPeriod($year, $month);

        return $this->service->calculate($this->service->createRun($period, $type, $this->actor), $this->actor);
    };
    $this->lockRun = fn ($run) => $this->service->lock($this->service->review($run, $this->actor), $this->actor);
});

it('creates a period with the configured cut-off window', function () {
    $p = $this->service->createPeriod(2026, 3);
    expect([$p->start_date->toDateString(), $p->end_date->toDateString(), $p->cutoff_start->toDateString(), $p->cutoff_end->toDateString()])
        ->toBe(['2026-03-01', '2026-03-31', '2026-02-21', '2026-03-20']);
    expect(fn () => $this->service->createPeriod(2026, 3))->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('PAYROLL_PERIOD_EXISTS'));
});

it('calculates the base case from real data and stores lines + snapshot', function () {
    $emp = ($this->staff)();
    $run = ($this->runFor)(2026, 1);

    $item = PayrollItem::query()->where('employee_id', $emp->id)->sole();
    expect($run->status)->toBe(PayrollRunStatus::CALCULATED)
        ->and([$item->gross, $item->total_deduction, $item->take_home_pay, $item->pph21])->toBe([14_000_000, 1_267_240, 12_732_760, 867_240])
        ->and($item->calculation_snapshot['input']['tax_tables']['ter_category'])->toBe('A')
        ->and($item->lines()->with('component')->get()->mapWithKeys(fn ($l) => [$l->component->code => $l->amount])->all())
        ->toMatchArray(['BASIC' => 10_000_000, 'T_KIN' => 4_000_000, 'JKK_C' => 24_000, 'PPH21' => 867_240]);
});

it('feeds alpha days and approved overtime from the cut-off window', function () {
    $emp = ($this->staff)();
    Attendance::factory()->create(['employee_id' => $emp->id, 'date' => '2026-01-12', 'status' => 'ALPHA']);
    Attendance::factory()->create(['employee_id' => $emp->id, 'date' => '2026-01-25', 'status' => 'ALPHA']); // di luar cut-off (s/d 20)
    OvertimeRequest::factory()->create(['employee_id' => $emp->id, 'date' => '2026-01-05', 'status' => 'APPROVED', 'actual_minutes' => 180, 'is_holiday' => false,
        'planned_start' => '2026-01-05 09:30:00+00', 'planned_end' => '2026-01-05 12:30:00+00']);
    ($this->runFor)(2026, 1);

    $input = PayrollItem::query()->sole()->calculation_snapshot['input'];
    expect($input['alpha_days'])->toBe(1)->and($input['overtime'])->toHaveCount(1)
        ->and(PayrollItem::query()->sole()->lines()->whereHas('component', fn ($q) => $q->where('code', 'OT'))->value('amount'))->toBe(317_919);
});

it('locks: decrements loans, records T_DIK, and refuses recalculation (409)', function () {
    $emp = ($this->staff)();
    FamilyMember::factory()->create(['employee_id' => $emp->id, 'birth_date' => '2015-01-01', 'education_level' => 'SD', 'is_married' => false, 'is_working' => false]);
    $period = $this->service->createPeriod(2026, 7);
    $loan = EmployeeLoan::factory()->create(['employee_id' => $emp->id, 'principal' => 1_200_000, 'installment' => 100_000, 'remaining' => 1_200_000, 'start_period_id' => $period->id]);

    $run = ($this->lockRun)(($this->runFor)(2026, 7));

    expect($run->status)->toBe(PayrollRunStatus::LOCKED)->and($run->locked_by)->toBe($this->actor->id)
        ->and($loan->fresh()->remaining)->toBe(1_100_000)
        ->and(AnnualAllowancePayment::query()->where('employee_id', $emp->id)->where('year', 2026)->count())->toBe(1);
    expect(fn () => $this->service->calculate($run, $this->actor))
        ->toThrow(fn (DomainError $e) => expect([$e->errorCode, $e->status])->toBe(['PAYROLL_RUN_LOCKED', 409]));

    // Run off-cycle Juli setelah lock → T_DIK tidak dobel.
    $offcycle = ($this->runFor)(2026, 7, PayrollRunType::OFFCYCLE);
    expect($offcycle->items()->sole()->lines()->whereHas('component', fn ($q) => $q->where('code', 'T_DIK'))->exists())->toBeFalse();
});

it('computes December tax from locked Jan–Nov runs', function () {
    ($this->staff)();
    foreach (range(1, 11) as $m) {
        ($this->lockRun)(($this->runFor)(2026, $m));
    }
    ($this->runFor)(2026, 12);

    $dec = PayrollItem::query()->whereHas('run.period', fn ($q) => $q->where('month', 12))->sole();
    expect($dec->calculation_snapshot['meta']['tax']['method'])->toBe('ANNUAL')
        ->and($dec->calculation_snapshot['input']['ytd']['pph21'])->toBe(11 * 867_240)
        ->and($dec->pph21)->toBe(937_560); // lihat PayrollCalculatorTest
});

it('applies adjustments targeted at the period and blocks a second regular run', function () {
    $emp = ($this->staff)();
    $period = $this->service->createPeriod(2026, 2);
    PayrollAdjustment::factory()->create(['employee_id' => $emp->id, 'target_period_id' => $period->id, 'amount' => 500_000,
        'component_id' => PayrollComponent::query()->where('code', 'ADJ')->value('id'), 'created_by' => $this->actor->id]);

    ($this->runFor)(2026, 2);
    expect(PayrollItem::query()->sole()->gross)->toBe(14_500_000)
        ->and(fn () => $this->service->createRun($period, PayrollRunType::REGULAR, $this->actor))
        ->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('PAYROLL_RUN_EXISTS'));
});

it('enforces the state machine and refuses to lock negative THP', function () {
    $emp = ($this->staff)();
    $period = $this->service->createPeriod(2026, 3);
    $draft = $this->service->createRun($period, PayrollRunType::REGULAR, $this->actor);
    expect(fn () => $this->service->review($draft, $this->actor))->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('PAYROLL_RUN_INVALID_STATE'));

    EmployeeLoan::factory()->create(['employee_id' => $emp->id, 'principal' => 50_000_000, 'installment' => 50_000_000, 'remaining' => 50_000_000, 'start_period_id' => $period->id]);
    $run = $this->service->review($this->service->calculate($draft, $this->actor), $this->actor);
    expect(fn () => $this->service->lock($run, $this->actor))->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('PAYROLL_NEGATIVE_THP'));

    $reopened = $this->service->reopen($run, $this->actor);
    expect($reopened->status)->toBe(PayrollRunStatus::CALCULATED)
        ->and(Activity::query()->where('event', 'payroll.run_reviewed')->exists())->toBeTrue();
});

it('prorates a mid-month joiner and excludes employees who left before the period', function () {
    ($this->staff)(['join_date' => '2026-01-15']); // 12 hari kerja aktif dari 22
    ($this->staff)(['status' => 'TERMINATED', 'end_date' => '2025-12-31']);
    ($this->runFor)(2026, 1);

    $item = PayrollItem::query()->sole();
    expect($item->calculation_snapshot['input']['workdays'])->toEqual(['period' => 22, 'active' => 12])
        ->and($item->lines()->whereHas('component', fn ($q) => $q->where('code', 'BASIC'))->value('amount'))->toBe(5_454_545); // 10 jt × 12/22 (Kamis 15 s/d Jumat 30)
});
