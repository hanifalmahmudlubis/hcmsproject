<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\System\Actions\AuditLogQuery;
use Carbon\CarbonImmutable;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->actor = userWithRole('hr_admin');
    $this->employee = Employee::factory()->create();
    activity()->performedOn($this->employee)->causedBy($this->actor)->event('employee.updated')
        ->withProperties(['nik_ktp' => '3273010101900001', 'bank_account' => '1234567890', 'password' => 'p4ss', 'basic_salary' => 9500000, 'status' => 'ACTIVE'])
        ->log('Karyawan diubah');
    activity('auth')->causedBy(userWithRole())->log('login');
});

it('lists audit logs with masked sensitive properties (paginated)', function () {
    Sanctum::actingAs(userWithRole('super_admin'));

    $res = $this->getJson('/api/v1/audit-logs?event=employee.updated')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.subject_type', 'Employee')
        ->assertJsonPath('data.0.causer.id', $this->actor->public_id)
        ->assertJsonPath('data.0.properties.nik_ktp', '****0001')
        ->assertJsonPath('data.0.properties.bank_account', '****7890')
        ->assertJsonPath('data.0.properties.password', '****')
        ->assertJsonPath('data.0.properties.basic_salary', '****') // super_admin tidak melihat gaji
        ->assertJsonPath('data.0.properties.status', 'ACTIVE')
        ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'total']]);

    expect($res->getContent())->not->toContain('3273010101900001')->not->toContain('1234567890')->not->toContain('p4ss');
});

it('shows money values only to payroll viewers', function () {
    Sanctum::actingAs(userWithRole('super_admin', 'payroll_officer'));

    $this->getJson('/api/v1/audit-logs?subject_type=Employee')->assertOk()->assertJsonPath('data.0.properties.basic_salary', 9500000);
});

it('filters by causer, subject type and date', function () {
    Sanctum::actingAs(userWithRole('super_admin'));

    $this->getJson('/api/v1/audit-logs?causer='.$this->actor->public_id)->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/audit-logs?subject_type=Employee')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/audit-logs?date_from='.CarbonImmutable::tomorrow(config('hcms.display_timezone'))->toDateString())->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/audit-logs?date_to='.CarbonImmutable::today(config('hcms.display_timezone'))->toDateString())->assertJsonCount(2, 'data');
});

it('validates audit log filters (422)', function () {
    Sanctum::actingAs(userWithRole('super_admin'));

    $this->getJson('/api/v1/audit-logs?causer=1&date_from=kemarin&subject_type=App\\Models')
        ->assertStatus(422)->assertJsonValidationErrors(['causer', 'date_from', 'subject_type'], 'error.details');
});

it('forbids audit logs without audit.view', function () {
    Sanctum::actingAs(userWithRole('hr_admin'));
    $this->getJson('/api/v1/audit-logs')->assertForbidden();

    $this->actingAs(userWithRole('hr_admin'))->get(route('settings.audit-logs.index'))->assertForbidden();
});

it('renders the audit log page with masking and filters', function () {
    $this->actingAs(userWithRole('super_admin'))->get(route('settings.audit-logs.index', ['event' => 'employee.updated']))
        ->assertOk()->assertSee('employee.updated')->assertSee('****0001')
        ->assertDontSee('3273010101900001')->assertDontSee('9500000')->assertDontSee('auth');
});

it('masks nested old/attributes values', function () {
    expect(AuditLogQuery::mask(['old' => ['npwp' => '012345678901234', 'name' => 'A'], 'attributes' => ['token' => 'abc']], false))
        ->toBe(['old' => ['npwp' => '****1234', 'name' => 'A'], 'attributes' => ['token' => '****']]);
});
