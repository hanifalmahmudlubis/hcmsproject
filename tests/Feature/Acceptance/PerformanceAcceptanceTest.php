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
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/../Attendance/helpers.php';

/** FR-KPI-04: skor akhir → kategori → faktor tunjangan kinerja. tukin_base 4.000.000 × faktor seed (1,2 / 1 / 0,8 / 0,5). */
it('FR-KPI-04: every category maps to its T_KIN factor', function (int $actual, string $category, int $expectedTkin) {
    $this->seed([PayrollComponentSeeder::class, PayrollSettingSeeder::class]);
    $hr = userWithRole('hr_admin', 'payroll_officer');
    $emp = Employee::factory()->create(['join_date' => '2020-01-01', 'ptkp_status' => 'TK/0', 'work_schedule_id' => null]);
    EmployeeSalary::factory()->create(['employee_id' => $emp->id, 'basic_salary' => 10_000_000, 'effective_from' => '2020-01-01']);
    $pos = Position::factory()->create(['grade_id' => Grade::factory()->create(['tukin_base_amount' => 4_000_000])->id]);
    EmployeeAssignment::factory()->create(['employee_id' => $emp->id, 'position_id' => $pos->id, 'effective_from' => '2020-01-01']);

    $perf = app(PerformanceService::class);
    $perf->openPeriod(PerformancePeriod::factory()->create(['start_date' => '2027-01-01', 'end_date' => '2027-06-30']), $hr);
    $review = PerformanceReview::query()->where('employee_id', $emp->id)->firstOrFail();
    $perf->setTargets($review, $hr, [['name' => 'Omzet', 'weight' => 100, 'target' => 100, 'unit' => '%', 'polarity' => 'HIGHER_BETTER']]);
    $perf->selfAssess($review, $hr, [$actual]);
    $perf->managerAssess($review, $hr, [$actual]);
    $perf->finalize($review, $hr);

    $payroll = app(PayrollRunService::class);
    $payroll->calculate($payroll->createRun($payroll->createPeriod(2027, 7), PayrollRunType::REGULAR, $hr), $hr);
    $tkin = PayrollItem::query()->where('employee_id', $emp->id)->sole()->lines()->with('component')->get()->firstWhere('component.code', 'T_KIN')->amount;

    expect($review->refresh()->category->value)->toBe($category)->and($tkin)->toBe($expectedTkin);
})->with([
    'ISTIMEWA ≥ 90' => [95, 'ISTIMEWA', 4_800_000],
    'BAIK ≥ 75' => [80, 'BAIK', 4_000_000],
    'CUKUP ≥ 60' => [65, 'CUKUP', 3_200_000],
    'KURANG < 60' => [40, 'KURANG', 2_000_000],
]);

/** FR-KPI-05: riwayat penilaian per karyawan — pemilik & atasan melihat, karyawan lain tidak. */
it('FR-KPI-05: an employee has a review history visible to the owner and the superior only', function () {
    $this->seed(PayrollSettingSeeder::class);
    $team = attendanceTeam();
    [$hrUser] = $team['hr'];
    [$stafUser, $stafEmp] = $team['staf'];
    $perf = app(PerformanceService::class);
    $perf->openPeriod(PerformancePeriod::factory()->create(['start_date' => '2027-01-01', 'end_date' => '2027-06-30']), $hrUser);

    $url = "/api/v1/performance/employees/{$stafEmp->public_id}/reviews";
    Sanctum::actingAs($stafUser);
    $this->getJson($url)->assertOk()->assertJsonCount(1, 'data');
    Sanctum::actingAs($team['kasi'][0]);
    $this->getJson($url)->assertOk()->assertJsonCount(1, 'data');
    Sanctum::actingAs($team['other'][0]);
    $this->getJson($url)->assertNotFound();
});
