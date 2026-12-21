<?php

use App\Domain\Approval\Enums\ApprovalActionType as Act;
use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Models\WorkLocation;
use App\Domain\Attendance\Models\WorkSchedule;
use App\Domain\Attendance\Services\DailyStatusCalculator;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Employee\Models\EmployeeSalary;
use App\Domain\Organization\Models\Position;
use App\Domain\Overtime\Actions\SubmitOvertimeRequest;
use App\Domain\Payroll\Enums\PayrollRunType;
use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Services\PayrollRunService;
use Carbon\CarbonImmutable;
use Database\Seeders\ApprovalFlowSeeder;
use Database\Seeders\PayrollComponentSeeder;
use Database\Seeders\PayrollSettingSeeder;

afterEach(fn () => CarbonImmutable::setTestNow());

/** docs/12 §3 E2E #4 sampai payroll: lembur disetujui + check-out lebih lambat → payroll membayar jam aktual yang benar. */
it('E2E #4 (full): approved overtime + late check-out → payroll pays the capped actual hours', function () {
    $this->seed([ApprovalFlowSeeder::class, PayrollComponentSeeder::class, PayrollSettingSeeder::class]);
    CarbonImmutable::setTestNow('2026-12-21 02:00:00'); // Senin 09:00 WIB

    $kasiPos = Position::factory()->structural(4)->create();
    $stafPos = Position::factory()->reportsTo($kasiPos)->create(['overtime_eligible' => true]);
    $kasi = userWithRole('manager');
    $kasiEmp = Employee::factory()->withUser($kasi)->create();
    EmployeeAssignment::factory()->create(['employee_id' => $kasiEmp->id, 'position_id' => $kasiPos->id, 'effective_from' => '2020-01-01']);
    $user = userWithRole();
    $emp = Employee::factory()->withUser($user)->create([
        'join_date' => '2020-01-01', 'ptkp_status' => 'TK/0',
        'work_location_id' => WorkLocation::factory()->create(['timezone' => 'Asia/Jakarta'])->id,
        'work_schedule_id' => WorkSchedule::factory()->create(['start_time' => '07:30', 'end_time' => '16:30', 'work_days' => [1, 2, 3, 4, 5]])->id,
    ]);
    EmployeeAssignment::factory()->create(['employee_id' => $emp->id, 'position_id' => $stafPos->id, 'effective_from' => '2020-01-01']);
    EmployeeSalary::factory()->create(['employee_id' => $emp->id, 'basic_salary' => 10_000_000, 'effective_from' => '2020-01-01']);

    // 3 jam rencana (16:30–19:30), disetujui atasan (1 level karena ≤ 3 jam & hari kerja)
    $ot = app(SubmitOvertimeRequest::class)->handle($emp->fresh(), $user, [
        'date' => '2026-12-21', 'start_time' => '16:30', 'end_time' => '19:30', 'reason' => 'Closing laporan',
    ]);
    app(ApprovalService::class)->act($ot->approvalRequest, $kasi, Act::APPROVE);

    // Check-out 20:00 (lewat rencana) → aktual dibatasi rencana = 180 menit
    Attendance::factory()->create(['employee_id' => $emp->id, 'date' => '2026-12-21', 'check_in_at' => '2026-12-21 00:25:00+00', 'check_out_at' => null]);
    CarbonImmutable::setTestNow('2026-12-21 13:00:00');
    app(DailyStatusCalculator::class)->recompute($emp->fresh(), '2026-12-21', tap(Attendance::query()->sole())->update(['check_out_at' => '2026-12-21 13:00:00+00']));
    expect($ot->fresh()->actual_minutes)->toBe(180);

    // Periode Jan 2027 (cut-off 21 Des–20 Jan) memuat lembur ini.
    // Hitungan manual: 3 jam hari kerja = 1,5 + 2 + 2 = 5,5 jam × 10.000.000/173 = 317.919,07 → 317.919
    $payroll = app(PayrollRunService::class);
    $actor = userWithRole('payroll_officer');
    $run = $payroll->calculate($payroll->createRun($payroll->createPeriod(2027, 1), PayrollRunType::REGULAR, $actor), $actor);

    $item = PayrollItem::query()->where('run_id', $run->id)->where('employee_id', $emp->id)->sole();
    expect($item->lines()->whereHas('component', fn ($q) => $q->where('code', 'OT'))->value('amount'))->toBe(317_919);
});
