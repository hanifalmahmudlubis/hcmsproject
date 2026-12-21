<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Employee\Models\EmployeeSalary;
use App\Domain\Organization\Models\Grade;
use App\Domain\Organization\Models\Position;
use App\Domain\Payroll\Enums\PayrollRunType;
use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Services\PayrollRunService;
use App\Support\Exceptions\DomainError;
use Database\Seeders\PayrollComponentSeeder;
use Database\Seeders\PayrollSettingSeeder;

/** Tahap 13C: THR off-cycle + filter BOD export. */
beforeEach(function () {
    $this->seed([PayrollComponentSeeder::class, PayrollSettingSeeder::class]);
    $this->service = app(PayrollRunService::class);
    $this->officer = userWithRole('payroll_officer');
    $this->approver = userWithRole('payroll_approver');
    $this->staff = function (string $join, ?int $bod = null): Employee {
        $emp = Employee::factory()->create(['join_date' => $join, 'ptkp_status' => 'TK/0', 'work_schedule_id' => null]);
        EmployeeSalary::factory()->create(['employee_id' => $emp->id, 'basic_salary' => 10_000_000, 'effective_from' => '2020-01-01']);
        $pos = Position::factory()->create(['grade_id' => Grade::factory()->create(['tukin_base_amount' => 4_000_000])->id,
            'bod_level' => $bod, 'is_structural' => $bod !== null]);
        EmployeeAssignment::factory()->create(['employee_id' => $emp->id, 'position_id' => $pos->id, 'effective_from' => '2020-01-01']);

        return $emp;
    };
    $this->lock = fn ($run) => $this->service->lock($this->service->review($run, $this->officer), $this->approver);
});

it('allows one THR run beside the regular run, but not two THR runs', function () {
    $period = $this->service->createPeriod(2026, 3);
    $this->service->createRun($period, PayrollRunType::REGULAR, $this->officer);
    $this->service->createRun($period, PayrollRunType::THR, $this->officer);

    expect(fn () => $this->service->createRun($period, PayrollRunType::THR, $this->officer))
        ->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('PAYROLL_RUN_EXISTS'));
});

it('calculates THR per tenure, skips <1 month, has no BPJS, and leaves the regular run untouched', function () {
    $long = ($this->staff)('2020-01-01');
    $half = ($this->staff)('2025-09-15');   // acuan 2026-03-31 → 6 bulan penuh
    $new = ($this->staff)('2026-03-20');    // < 1 bulan

    $period = $this->service->createPeriod(2026, 3);
    $regular = $this->service->calculate($this->service->createRun($period, PayrollRunType::REGULAR, $this->officer), $this->officer);
    $before = PayrollItem::query()->where('run_id', $regular->id)->orderBy('id')->pluck('take_home_pay', 'employee_id')->all();

    $thr = $this->service->calculate($this->service->createRun($period, PayrollRunType::THR, $this->officer), $this->officer);
    $items = PayrollItem::query()->where('run_id', $thr->id)->get()->keyBy('employee_id');

    expect($items->keys()->all())->toContain($long->id, $half->id)->not->toContain($new->id)
        ->and($items[$long->id]->gross)->toBe(10_000_000)
        ->and($items[$half->id]->gross)->toBe(5_000_000)
        ->and($items[$long->id]->lines()->with('component')->get()->pluck('component.code')->sort()->values()->all())->toBe(['PPH21', 'THR'])
        ->and($items[$long->id]->calculation_snapshot['meta']['tax'])->toMatchArray(['method' => 'TER_DIFF', 'regular_source' => 'RUN'])
        ->and($items[$long->id]->pph21)->toBeGreaterThan(0)
        ->and(PayrollItem::query()->where('run_id', $regular->id)->orderBy('id')->pluck('take_home_pay', 'employee_id')->all())->toBe($before);

    $locked = ($this->lock)($thr);
    expect($locked->status->value)->toBe('LOCKED');
});

it('feeds a LOCKED THR run into December annual tax YTD of the regular run', function () {
    $emp = ($this->staff)('2020-01-01');
    $period = $this->service->createPeriod(2026, 12);
    $thr = ($this->lock)($this->service->calculate($this->service->createRun($period, PayrollRunType::THR, $this->officer), $this->officer));
    $thrItem = PayrollItem::query()->where('run_id', $thr->id)->sole();

    $regular = $this->service->calculate($this->service->createRun($period, PayrollRunType::REGULAR, $this->officer), $this->officer);
    $input = PayrollItem::query()->where('run_id', $regular->id)->where('employee_id', $emp->id)->sole()->calculation_snapshot['input'];

    expect($input['ytd'])->toMatchArray(['bruto' => 10_000_000, 'pph21' => $thrItem->pph21]);
});

it('hides BOD rows from export unless the user can lock payroll', function () {
    ($this->staff)('2020-01-01');
    $bod = ($this->staff)('2020-01-01', 4);
    $run = ($this->lock)($this->service->calculate($this->service->createRun($this->service->createPeriod(2026, 1), PayrollRunType::REGULAR, $this->officer), $this->officer));
    $rows = fn ($user) => count(array_filter(explode("\n", $this->actingAs($user)->get(route('payroll.runs.export', [$run, 'format' => 'xlsx']))->assertOk()->streamedContent())));

    expect($rows($this->officer))->toBe(2)   // header + 1 non-BOD
        ->and($rows($this->approver))->toBe(3)
        ->and($bod->full_name)->not->toBeEmpty();
});
