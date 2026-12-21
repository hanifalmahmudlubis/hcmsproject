<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeSalary;
use App\Domain\Payroll\Enums\PayrollRunStatus;
use App\Domain\Payroll\Enums\PayrollRunType;
use App\Domain\Payroll\Models\EmployeeLoan;
use App\Domain\Payroll\Models\PayrollAdjustment;
use App\Domain\Payroll\Models\PayrollComponent;
use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Models\PayrollPeriod;
use App\Domain\Payroll\Models\PayrollSetting;
use App\Domain\Payroll\Services\PayrollRunService;
use Database\Seeders\PayrollComponentSeeder;
use Database\Seeders\PayrollSettingSeeder;

beforeEach(function () {
    $this->seed([PayrollComponentSeeder::class, PayrollSettingSeeder::class]);
    $this->officer = userWithRole('payroll_officer');
    $this->approver = userWithRole('payroll_approver');
    $this->employee = Employee::factory()->create(['join_date' => '2020-01-01', 'ptkp_status' => 'TK/0', 'work_schedule_id' => null, 'full_name' => 'Budi Santoso']);
    EmployeeSalary::factory()->create(['employee_id' => $this->employee->id, 'basic_salary' => 10_000_000, 'effective_from' => '2020-01-01']);
    $service = app(PayrollRunService::class);
    $this->period = $service->createPeriod(2026, 1);
    $this->run = $service->createRun($this->period, PayrollRunType::REGULAR, $this->officer);
});

it('shows payroll pages to the right role and 403 to a plain employee', function () {
    $pages = [route('payroll.runs.index') => $this->approver, route('payroll.runs.show', $this->run) => $this->approver,
        route('payroll.components.index') => $this->officer, route('payroll.components.edit', 'BASIC') => $this->officer,
        route('payroll.settings.index') => $this->officer, route('payroll.adjustments.index') => $this->officer, route('payroll.loans.index') => $this->officer];
    $employee = userWithRole();
    foreach ($pages as $url => $user) {
        $this->actingAs($user)->get($url)->assertOk();
        $this->actingAs($employee)->get($url)->assertForbidden();
    }
    $this->actingAs($this->officer)->get(route('payroll.runs.create'))->assertRedirect(route('payroll.runs.index'));
    $this->actingAs($this->approver)->get(route('payroll.settings.index'))->assertForbidden();
    $this->actingAs($this->approver)->get(route('payroll.loans.index'))->assertForbidden();
});

it('creates a period and a run from the index page', function () {
    $this->actingAs($this->officer)->post(route('payroll.periods.store'), ['year' => 2026, 'month' => 2])->assertSessionHasNoErrors()->assertRedirect();
    $this->post(route('payroll.periods.store'), ['year' => 2026, 'month' => 13])->assertSessionHasErrors('month');

    $period = PayrollPeriod::query()->where('month', 2)->sole();
    $this->post(route('payroll.runs.store'), ['period_id' => $period->public_id, 'type' => 'REGULAR'])->assertRedirect();
    $this->post(route('payroll.runs.store'), ['period_id' => $period->public_id, 'type' => 'REGULAR'])->assertSessionHasErrors('period_id');
    $this->get(route('payroll.runs.index'))->assertOk()->assertSee('Februari 2026');
});

it('walks the run through calculate → review → lock with the confirm dialog and item detail', function () {
    $this->actingAs($this->officer)->post(route('payroll.runs.calculate', $this->run))->assertSessionHas('status');
    $this->get(route('payroll.runs.show', $this->run))->assertOk()
        ->assertSee('Budi Santoso')->assertSee('Rp 10.000.000')->assertSee('Hitung ulang');

    $item = PayrollItem::query()->sole();
    $this->get(route('payroll.items.show', $item))->assertOk()->assertSee('Gaji Pokok')->assertSee('Rp 10.000.000')
        ->assertSee('TER kategori A');

    $this->post(route('payroll.runs.review', $this->run))->assertSessionHasNoErrors();
    $this->post(route('payroll.runs.lock', $this->run))->assertForbidden();

    $this->actingAs($this->approver)->get(route('payroll.runs.show', $this->run))->assertOk()
        ->assertSee('Setelah dikunci, perubahan hanya lewat adjustment periode berikutnya. Total THP Rp 9.', false)->assertSee('untuk 1 karyawan');
    $this->post(route('payroll.runs.lock', $this->run))->assertSessionHasNoErrors();
    expect($this->run->fresh()->status)->toBe(PayrollRunStatus::LOCKED);

    $this->actingAs($this->officer)->from(route('payroll.runs.show', $this->run))->post(route('payroll.runs.calculate', $this->run))
        ->assertRedirect(route('payroll.runs.show', $this->run))->assertSessionHasErrors('run');
});

it('flags anomalies (negative THP) in the summary and the filtered list', function () {
    EmployeeLoan::factory()->create(['employee_id' => $this->employee->id, 'principal' => 50_000_000, 'installment' => 50_000_000, 'remaining' => 50_000_000, 'start_period_id' => $this->period->id]);
    $this->actingAs($this->officer)->post(route('payroll.runs.calculate', $this->run));

    $this->get(route('payroll.runs.show', [$this->run, 'anomalies' => 1]))->assertOk()->assertSee('NEGATIVE_THP')->assertSee('Budi Santoso');
    $this->getJson('/api/v1/payroll/runs/'.$this->run->public_id)->assertJsonPath('data.totals.anomalies', 1);
});

it('saves components, settings, adjustments and loans from the web forms', function () {
    $this->actingAs($this->officer);
    $this->post(route('payroll.components.store'), ['code' => 'T_MAKAN', 'name' => 'Uang Makan', 'kind' => 'EARNING', 'is_taxable' => '0', 'is_active' => '1'])
        ->assertRedirect(route('payroll.components.index'));
    $this->patch(route('payroll.components.update', 'T_MAKAN'), ['code' => 'T_MAKAN', 'name' => 'Uang Makan Harian', 'kind' => 'EARNING', 'is_taxable' => '1', 'is_active' => '0'])
        ->assertRedirect();
    expect(PayrollComponent::query()->where('code', 'T_MAKAN')->first()->only('name', 'is_taxable', 'is_active'))
        ->toBe(['name' => 'Uang Makan Harian', 'is_taxable' => true, 'is_active' => false]);

    $this->post(route('payroll.settings.store'), ['key' => 'bpjs', 'effective_from' => '2027-01-01', 'value' => 'not json'])->assertSessionHasErrors('value');
    $this->post(route('payroll.settings.store'), ['key' => 'bpjs', 'effective_from' => '2027-01-01', 'value' => '{"jkk_rate": "0.0024"}'])->assertSessionHasNoErrors();
    expect(PayrollSetting::query()->where('key', 'bpjs')->whereDate('effective_from', '2027-01-01')->value('value'))->toBe(['jkk_rate' => '0.0024']);
    $this->get(route('payroll.settings.index'))->assertOk()->assertSee('jkk_rate');

    $this->post(route('payroll.adjustments.store'), ['employee_id' => $this->employee->public_id, 'target_period_id' => $this->period->public_id,
        'component' => 'ADJ', 'amount' => '250000', 'reason' => 'Kurang bayar lembur'])->assertSessionHasNoErrors();
    $this->post(route('payroll.loans.store'), ['employee_id' => $this->employee->public_id, 'principal' => '3000000', 'installment' => '500000',
        'start_period_id' => $this->period->public_id])->assertSessionHasNoErrors();
    $this->get(route('payroll.adjustments.index'))->assertOk()->assertSee('Kurang bayar lembur')->assertSee('Rp 250.000');
    $this->get(route('payroll.loans.index'))->assertOk()->assertSee('Rp 3.000.000');
    expect(PayrollAdjustment::count())->toBe(1)->and(EmployeeLoan::query()->sole()->remaining)->toBe(3_000_000);
});
