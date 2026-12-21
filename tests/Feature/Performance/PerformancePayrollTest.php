<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Employee\Models\EmployeeSalary;
use App\Domain\Organization\Models\Grade;
use App\Domain\Organization\Models\Position;
use App\Domain\Payroll\Enums\PayrollRunType;
use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Services\PayrollRunService;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Models\PerformanceReview;
use App\Domain\Performance\Services\PerformanceService;
use Database\Seeders\PayrollComponentSeeder;
use Database\Seeders\PayrollSettingSeeder;

/** EXIT CRITERIA Tahap 10: kategori review FINAL mengubah T_KIN pada run payroll. */
it('feeds a FINAL ISTIMEWA review into payroll: T_KIN = tukin_base × 1.2', function () {
    $this->seed([PayrollComponentSeeder::class, PayrollSettingSeeder::class]);
    $hr = userWithRole('hr_admin', 'payroll_officer');
    $emp = Employee::factory()->create(['join_date' => '2020-01-01', 'ptkp_status' => 'TK/0', 'work_schedule_id' => null]);
    EmployeeSalary::factory()->create(['employee_id' => $emp->id, 'basic_salary' => 10_000_000, 'effective_from' => '2020-01-01']);
    $pos = Position::factory()->create(['grade_id' => Grade::factory()->create(['tukin_base_amount' => 4_000_000])->id]);
    EmployeeAssignment::factory()->create(['employee_id' => $emp->id, 'position_id' => $pos->id, 'effective_from' => '2020-01-01']);

    $tkin = function () use ($emp, $hr) {
        $svc = app(PayrollRunService::class);
        $period = $svc->createPeriod(2027, 7);
        $svc->calculate($svc->createRun($period, PayrollRunType::REGULAR, $hr), $hr);

        return PayrollItem::query()->where('employee_id', $emp->id)->latest('id')->first()->lines()->with('component')->get()
            ->firstWhere('component.code', 'T_KIN')->amount;
    };

    $perf = app(PerformanceService::class);
    $period = PerformancePeriod::factory()->create(['start_date' => '2027-01-01', 'end_date' => '2027-06-30']);
    $perf->openPeriod($period, $hr);
    $review = PerformanceReview::query()->where('employee_id', $emp->id)->firstOrFail();
    $perf->setTargets($review, $hr, [['name' => 'Omzet', 'weight' => 100, 'target' => 100, 'unit' => '%', 'polarity' => 'HIGHER_BETTER']]);
    $perf->selfAssess($review, $hr, [110]);
    $perf->managerAssess($review, $hr, [110]);
    $perf->finalize($review, $hr);

    expect($review->refresh()->category->value)->toBe('ISTIMEWA')->and($review->final_score)->toBe('110.00')
        ->and($tkin())->toBe(4_800_000);
});
