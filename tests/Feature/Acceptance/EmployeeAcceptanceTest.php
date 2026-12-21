<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Employee\Models\EmployeeSalary;
use App\Domain\Organization\Models\Grade;
use App\Domain\Organization\Models\Position;
use App\Domain\Payroll\Enums\PayrollRunType;
use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Services\PayrollRunService;
use Database\Seeders\PayrollComponentSeeder;
use Database\Seeders\PayrollSettingSeeder;
use Laravel\Sanctum\Sanctum;

/** AC FR-EMP-06: promosi per 1 Maret → jabatan aktif berubah mulai 1 Maret, riwayat tetap, payroll Februari memakai jabatan lama. */
it('AC FR-EMP-06: promotion effective 1 March changes payroll from March only; February keeps the old position', function () {
    $this->seed([PayrollComponentSeeder::class, PayrollSettingSeeder::class]);
    $oldPos = Position::factory()->create(['grade_id' => Grade::factory()->create(['tukin_base_amount' => 4_000_000])->id]);
    $newPos = Position::factory()->structural(4)->create(['grade_id' => Grade::factory()->create(['tukin_base_amount' => 6_000_000])->id]);
    $emp = Employee::factory()->create(['join_date' => '2020-01-01', 'ptkp_status' => 'TK/0', 'work_schedule_id' => null]);
    EmployeeSalary::factory()->create(['employee_id' => $emp->id, 'basic_salary' => 10_000_000, 'effective_from' => '2020-01-01']);
    EmployeeAssignment::factory()->create(['employee_id' => $emp->id, 'position_id' => $oldPos->id, 'effective_from' => '2020-01-01']);

    Sanctum::actingAs(userWithRole('hr_admin'));
    $this->postJson("/api/v1/employees/{$emp->public_id}/assignments", ['position' => $newPos->code, 'effective_from' => '2026-03-01'])->assertCreated();

    $payroll = app(PayrollRunService::class);
    $officer = userWithRole('payroll_officer');
    $lines = function (int $month) use ($payroll, $officer, $emp) {
        $run = $payroll->calculate($payroll->createRun($payroll->createPeriod(2026, $month), PayrollRunType::REGULAR, $officer), $officer);

        return PayrollItem::query()->where('run_id', $run->id)->where('employee_id', $emp->id)->sole()->lines()->with('component')->get()
            ->mapWithKeys(fn ($l) => [$l->component->code => $l->amount])->all();
    };

    $feb = $lines(2);
    $mar = $lines(3);
    expect($feb['T_KIN'])->toBe(4_000_000)->and($feb['T_JAB'] ?? 0)->toBe(0)
        ->and($mar['T_KIN'])->toBe(6_000_000)->and($mar['T_JAB'])->toBeGreaterThan(0);
    expect($emp->assignments()->count())->toBe(2); // riwayat lama tetap ada
});

/** FR-PAY-05 sisi keluar: proration untuk karyawan yang berhenti di tengah periode (hari kerja aktif / hari kerja periode). */
it('FR-PAY-05: prorates BASIC for an employee leaving mid-period and applies the final-month tax rule', function () {
    $this->seed([PayrollComponentSeeder::class, PayrollSettingSeeder::class]);
    $pos = Position::factory()->create();
    $emp = Employee::factory()->create(['join_date' => '2020-01-01', 'end_date' => '2026-01-15', 'status' => 'ACTIVE', 'ptkp_status' => 'TK/0', 'work_schedule_id' => null]);
    EmployeeSalary::factory()->create(['employee_id' => $emp->id, 'basic_salary' => 10_000_000, 'effective_from' => '2020-01-01']);
    EmployeeAssignment::factory()->create(['employee_id' => $emp->id, 'position_id' => $pos->id, 'effective_from' => '2020-01-01']);

    $payroll = app(PayrollRunService::class);
    $officer = userWithRole('payroll_officer');
    $run = $payroll->calculate($payroll->createRun($payroll->createPeriod(2026, 1), PayrollRunType::REGULAR, $officer), $officer);

    $item = PayrollItem::query()->where('run_id', $run->id)->where('employee_id', $emp->id)->sole();
    // Januari 2026: 22 hari kerja; aktif 1–15 Jan = Kam 1, Jum 2, 5–9, 12–15 = 11 hari → 10.000.000 × 11/22
    expect($item->calculation_snapshot['input']['workdays'])->toEqual(['period' => 22, 'active' => 11])
        ->and($item->lines()->whereHas('component', fn ($q) => $q->where('code', 'BASIC'))->value('amount'))->toBe(5_000_000)
        ->and($item->calculation_snapshot['input']['final_period'])->toBeTrue();
});
