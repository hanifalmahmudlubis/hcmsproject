<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Employee\Models\EmployeeSalary;
use App\Domain\Organization\Models\Grade;
use App\Domain\Organization\Models\Position;
use App\Domain\Payroll\Models\EmployeeLoan;
use App\Domain\Payroll\Models\PayrollComponent;
use App\Domain\Payroll\Models\PayrollPeriod;
use Database\Seeders\PayrollComponentSeeder;
use Database\Seeders\PayrollSettingSeeder;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

/** API payroll inti (docs/08 §Payroll). Queue = sync di test, jadi calculate selesai sebelum 202 dikembalikan. */
beforeEach(function () {
    $this->seed([PayrollComponentSeeder::class, PayrollSettingSeeder::class]);
    $this->officer = userWithRole('payroll_officer');
    $this->approver = userWithRole('payroll_approver');
    $this->employee = Employee::factory()->create(['join_date' => '2020-01-01', 'ptkp_status' => 'TK/0', 'work_schedule_id' => null]);
    EmployeeSalary::factory()->create(['employee_id' => $this->employee->id, 'basic_salary' => 10_000_000, 'effective_from' => '2020-01-01']);
    $pos = Position::factory()->create(['grade_id' => Grade::factory()->create(['tukin_base_amount' => 4_000_000])->id]);
    EmployeeAssignment::factory()->create(['employee_id' => $this->employee->id, 'position_id' => $pos->id, 'effective_from' => '2020-01-01']);
    $this->period = function (int $month = 1): string {
        Sanctum::actingAs($this->officer);

        return $this->postJson('/api/v1/payroll/periods', ['year' => 2026, 'month' => $month])->assertCreated()->json('data.id');
    };
});

it('runs the full cycle: period → run → calculate (202) → items → review → lock → recalculate 409', function () {
    $periodId = ($this->period)();
    $this->getJson('/api/v1/payroll/periods')->assertOk()->assertJsonPath('data.0.id', $periodId)->assertJsonPath('data.0.cutoff_end', '2026-01-20');

    $runId = $this->postJson('/api/v1/payroll/runs', ['period_id' => $periodId])->assertCreated()
        ->assertJsonPath('data.type', 'REGULAR')->assertJsonPath('data.status', 'DRAFT')->json('data.id');
    $this->postJson('/api/v1/payroll/runs', ['period_id' => $periodId])->assertStatus(409)->assertJsonPath('error.code', 'PAYROLL_RUN_EXISTS');

    $this->postJson("/api/v1/payroll/runs/$runId/calculate")->assertStatus(202)->assertJsonPath('data.id', $runId);
    $this->getJson("/api/v1/payroll/runs/$runId")->assertOk()->assertJsonPath('data.status', 'CALCULATED')->assertJsonPath('data.progress', 100)
        ->assertJsonPath('data.totals', ['employees' => 1, 'gross' => 14_000_000, 'total_deduction' => 1_267_240, 'take_home_pay' => 12_732_760, 'pph21' => 867_240, 'anomalies' => 0]);

    $this->getJson("/api/v1/payroll/runs/$runId/items")->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.employee', ['id' => $this->employee->public_id, 'employee_number' => $this->employee->employee_number, 'full_name' => $this->employee->full_name])
        ->assertJsonPath('data.0.take_home_pay', 12_732_760)->assertJsonPath('data.0.flags', [])->assertJsonMissingPath('data.0.lines');
    $lines = collect($this->getJson("/api/v1/payroll/runs/$runId/items?include=lines")->assertOk()->json('data.0.lines'));
    expect($lines->firstWhere('code', 'BASIC'))->toMatchArray(['name' => 'Gaji Pokok', 'kind' => 'EARNING', 'amount' => 10_000_000]);
    $this->getJson("/api/v1/payroll/runs/$runId/items?include=bogus")->assertStatus(422);

    // Officer tidak boleh mengunci; approver tidak boleh review.
    $this->postJson("/api/v1/payroll/runs/$runId/lock")->assertForbidden();
    $this->postJson("/api/v1/payroll/runs/$runId/review")->assertOk()->assertJsonPath('data.status', 'REVIEWED');
    $this->postJson("/api/v1/payroll/runs/$runId/calculate")->assertStatus(409)->assertJsonPath('error.code', 'PAYROLL_RUN_INVALID_STATE');

    Sanctum::actingAs($this->approver);
    $this->postJson("/api/v1/payroll/runs/$runId/review")->assertForbidden();
    $this->postJson("/api/v1/payroll/runs/$runId/reopen")->assertOk()->assertJsonPath('data.status', 'CALCULATED');
    Sanctum::actingAs($this->officer);
    $this->postJson("/api/v1/payroll/runs/$runId/review")->assertOk();

    Sanctum::actingAs($this->approver);
    $this->postJson("/api/v1/payroll/runs/$runId/lock")->assertOk()->assertJsonPath('data.status', 'LOCKED');
    $this->postJson("/api/v1/payroll/runs/$runId/reopen")->assertStatus(409)->assertJsonPath('error.code', 'PAYROLL_RUN_LOCKED');

    Sanctum::actingAs($this->officer);
    $this->postJson("/api/v1/payroll/runs/$runId/calculate")->assertStatus(409)->assertJsonPath('error.code', 'PAYROLL_RUN_LOCKED');
});

it('validates periods and runs (422) and rejects duplicates (409)', function () {
    Sanctum::actingAs($this->officer);
    $this->postJson('/api/v1/payroll/periods', ['year' => 1999, 'month' => 13])->assertStatus(422)->assertJsonValidationErrors(['year', 'month'], 'error.details');
    $this->postJson('/api/v1/payroll/runs', ['period_id' => fake()->uuid(), 'type' => 'BONUS'])->assertStatus(422)
        ->assertJsonValidationErrors(['period_id', 'type'], 'error.details');
    ($this->period)();
    // Terakhir: unique violation membatalkan transaksi test (RefreshDatabase) di Postgres.
    $this->postJson('/api/v1/payroll/periods', ['year' => 2026, 'month' => 1])->assertStatus(409)->assertJsonPath('error.code', 'PAYROLL_PERIOD_EXISTS');
});

it('returns 404 for unknown runs and 403 for employees', function () {
    Sanctum::actingAs($this->officer);
    $this->getJson('/api/v1/payroll/runs/'.fake()->uuid())->assertNotFound();

    $runId = $this->postJson('/api/v1/payroll/runs', ['period_id' => ($this->period)()])->json('data.id');
    Sanctum::actingAs(userWithRole());
    foreach (['get' => ["/payroll/runs/$runId", "/payroll/runs/$runId/items", '/payroll/periods', '/payroll/components', '/payroll/settings', '/payroll/adjustments', '/payroll/loans'],
        'post' => ["/payroll/runs/$runId/calculate", "/payroll/runs/$runId/review", "/payroll/runs/$runId/reopen", "/payroll/runs/$runId/lock", '/payroll/runs', '/payroll/periods']] as $method => $uris) {
        foreach ($uris as $uri) {
            $this->json($method, '/api/v1'.$uri)->assertForbidden();
        }
    }
});

it('manages components: create, update, code rules, no calculator_class from input, configure only', function () {
    Sanctum::actingAs($this->officer);
    $this->postJson('/api/v1/payroll/components', ['code' => 'T_TRANSPORT', 'name' => 'Tunjangan Transport', 'kind' => 'EARNING', 'is_taxable' => true,
        'calculator_class' => 'App\\Evil'])->assertCreated()->assertJsonPath('data.code', 'T_TRANSPORT')->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.is_system', false);
    expect(PayrollComponent::query()->where('code', 'T_TRANSPORT')->value('calculator_class'))->toBeNull()
        ->and(Activity::query()->where('event', 'payroll.component_created')->exists())->toBeTrue();

    $this->postJson('/api/v1/payroll/components', ['code' => 'T_TRANSPORT', 'name' => 'x', 'kind' => 'BONUS'])->assertStatus(422)
        ->assertJsonValidationErrors(['code', 'kind'], 'error.details');
    $this->postJson('/api/v1/payroll/components', ['code' => 'bad-code', 'name' => 'x', 'kind' => 'EARNING'])->assertStatus(422)
        ->assertJsonValidationErrors(['code'], 'error.details');
    $this->putJson('/api/v1/payroll/components/T_TRANSPORT', ['code' => 'T_TRANSPORT', 'name' => 'Transport', 'kind' => 'EARNING', 'is_active' => false])
        ->assertOk()->assertJsonPath('data.name', 'Transport')->assertJsonPath('data.is_active', false)->assertJsonPath('data.is_taxable', true);
    $this->getJson('/api/v1/payroll/components')->assertOk()->assertJsonCount(PayrollComponent::count(), 'data');

    Sanctum::actingAs($this->approver);
    $this->getJson('/api/v1/payroll/components')->assertForbidden();
});

it('adds setting versions; duplicate key+date is 409; value must be an object', function () {
    Sanctum::actingAs($this->officer);
    $body = ['key' => 'tukin', 'effective_from' => '2027-01-01', 'value' => ['default_category' => 'B', 'multipliers' => ['A' => '1.10']]];
    $this->postJson('/api/v1/payroll/settings', $body)->assertCreated()->assertJsonPath('data.value.default_category', 'B');
    $this->postJson('/api/v1/payroll/settings', $body)->assertStatus(409)->assertJsonPath('error.code', 'PAYROLL_SETTING_EXISTS');
    $this->postJson('/api/v1/payroll/settings', ['key' => 'gaji', 'effective_from' => '01-01-2027', 'value' => [1, 2]])->assertStatus(422)
        ->assertJsonValidationErrors(['key', 'effective_from', 'value'], 'error.details');
    $this->getJson('/api/v1/payroll/settings')->assertOk()->assertJsonFragment(['key' => 'tukin', 'effective_from' => '2027-01-01']);
    expect(Activity::query()->where('event', 'payroll.setting_created')->count())->toBe(1);
});

it('creates adjustments and refuses a period whose regular run is locked (409)', function () {
    $periodId = ($this->period)();
    $body = ['employee_id' => $this->employee->public_id, 'target_period_id' => $periodId, 'component' => 'ADJ', 'amount' => -150_000, 'reason' => 'Kelebihan bayar'];
    $this->postJson('/api/v1/payroll/adjustments', $body)->assertCreated()->assertJsonPath('data.amount', -150_000)
        ->assertJsonPath('data.employee.id', $this->employee->public_id)->assertJsonPath('data.component', 'ADJ');
    $this->postJson('/api/v1/payroll/adjustments', ['amount' => 0, 'component' => 'JKK_C'] + $body)->assertStatus(422)
        ->assertJsonValidationErrors(['amount', 'component'], 'error.details'); // EMPLOYER tidak boleh
    $this->postJson('/api/v1/payroll/adjustments', ['amount' => 1.5] + $body)->assertStatus(422)->assertJsonValidationErrors(['amount'], 'error.details');
    $this->getJson('/api/v1/payroll/adjustments')->assertOk()->assertJsonCount(1, 'data');

    $runId = $this->postJson('/api/v1/payroll/runs', ['period_id' => $periodId])->json('data.id');
    $this->postJson("/api/v1/payroll/runs/$runId/calculate")->assertStatus(202);
    $this->postJson("/api/v1/payroll/runs/$runId/review")->assertOk();
    Sanctum::actingAs($this->approver);
    $this->postJson("/api/v1/payroll/runs/$runId/lock")->assertOk();

    Sanctum::actingAs($this->officer);
    $this->postJson('/api/v1/payroll/adjustments', $body)->assertStatus(409)->assertJsonPath('error.code', 'PAYROLL_PERIOD_LOCKED');
    expect(Activity::query()->where('event', 'payroll.adjustment_created')->count())->toBe(1);
});

it('creates loans with remaining = principal; installment must not exceed principal', function () {
    $periodId = ($this->period)();
    $this->postJson('/api/v1/payroll/loans', ['employee_id' => $this->employee->public_id, 'principal' => 1_200_000, 'installment' => 100_000, 'start_period_id' => $periodId])
        ->assertCreated()->assertJsonPath('data.remaining', 1_200_000)->assertJsonPath('data.start_period.id', $periodId);
    $this->postJson('/api/v1/payroll/loans', ['employee_id' => $this->employee->public_id, 'principal' => 100, 'installment' => 200, 'start_period_id' => $periodId])
        ->assertStatus(422)->assertJsonValidationErrors(['installment'], 'error.details');
    $this->postJson('/api/v1/payroll/loans', [])->assertStatus(422)->assertJsonValidationErrors(['employee_id', 'principal', 'installment', 'start_period_id'], 'error.details');
    $this->getJson('/api/v1/payroll/loans')->assertOk()->assertJsonCount(1, 'data');
    expect(EmployeeLoan::query()->sole()->employee_id)->toBe($this->employee->id)
        ->and(Activity::query()->where('event', 'payroll.loan_created')->exists())->toBeTrue();

    Sanctum::actingAs($this->approver);
    $this->getJson('/api/v1/payroll/loans')->assertForbidden();
    expect(PayrollPeriod::count())->toBe(1);
});
