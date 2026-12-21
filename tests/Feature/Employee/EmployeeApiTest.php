<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Models\Position;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $mgrPos = Position::factory()->structural(2)->create();
    $stafPos = Position::factory()->reportsTo($mgrPos)->create();
    $otherPos = Position::factory()->structural(2)->create();

    $make = function (Position $pos, string ...$roles) {
        $user = userWithRole(...$roles);
        $emp = Employee::factory()->withUser($user)->create();
        EmployeeAssignment::factory()->create(['employee_id' => $emp->id, 'position_id' => $pos->id]);

        return [$user, $emp];
    };

    [$this->mgrUser, $this->mgr] = $make($mgrPos, 'manager');
    [$this->stafUser, $this->staf] = $make($stafPos);
    [$this->otherUser, $this->other] = $make($otherPos, 'manager');
    $this->hr = userWithRole('hr_admin');
});

function employeePayload(array $override = []): array
{
    return [
        'employee_number' => '90000001',
        'full_name' => 'Budi Santoso',
        'nik_ktp' => '3201010101010001',
        'npwp' => '01.234.567.8-901.000',
        'bank_account' => '1234567890',
        'employment_type' => 'PERMANENT',
        'join_date' => '2024-01-02',
        ...$override,
    ];
}

it('lists employees within scope with pagination and no sensitive fields', function () {
    $this->staf->update(['nik_ktp_enc' => '3201010101010009', 'nik_ktp_hash' => Employee::hashNik('3201010101010009')]);
    Sanctum::actingAs($this->mgrUser);

    $res = $this->getJson('/api/v1/employees?per_page=10')->assertOk()
        ->assertJsonPath('meta.total', 2);
    $ids = collect($res->json('data'))->pluck('id');
    expect($ids)->toContain($this->staf->public_id)->not->toContain($this->other->public_id);
    expect($res->getContent())->not->toContain('3201010101010009')->not->toContain('nik_ktp');
});

it('filters list by search, unit, level and status', function () {
    $this->staf->update(['full_name' => 'Zulkifli Unik', 'nik_ktp_hash' => Employee::hashNik('3201010101010009')]);
    $this->other->update(['status' => 'INACTIVE', 'end_date' => '2026-01-01']);
    Sanctum::actingAs($this->hr);

    $names = fn (string $q) => collect($this->getJson('/api/v1/employees?'.$q)->assertOk()->json('data'))->pluck('id')->all();

    expect($names('filter[search]=zulki'))->toBe([$this->staf->public_id])
        ->and($names('filter[search]=3201010101010009'))->toBe([$this->staf->public_id])
        ->and($names('filter[search]='.$this->mgr->employee_number))->toBe([$this->mgr->public_id])
        ->and($names('filter[status]=INACTIVE'))->toBe([$this->other->public_id])
        ->and($names('filter[bod_level]=2'))->toHaveCount(2)
        ->and($names('filter[org_unit]='.$this->other->assignments()->first()->position->orgUnit->code))->toBe([$this->other->public_id]);
});

it('rejects invalid list filters', function () {
    Sanctum::actingAs($this->hr);
    $this->getJson('/api/v1/employees?filter[foo]=1')->assertStatus(422);
    $this->getJson('/api/v1/employees?per_page=500')->assertStatus(422);
});

it('forbids listing to a plain employee', function () {
    Sanctum::actingAs($this->stafUser);
    $this->getJson('/api/v1/employees')->assertForbidden();
});

it('shows detail to self (masked), in-scope manager (masked) and HR (full)', function () {
    $this->staf->update(['nik_ktp_enc' => '3201010101010009', 'npwp_enc' => '012345678901000']);

    Sanctum::actingAs($this->stafUser);
    $this->getJson("/api/v1/employees/{$this->staf->public_id}")->assertOk()
        ->assertJsonPath('data.nik_ktp', '****0009')->assertJsonPath('data.npwp', '****1000');

    Sanctum::actingAs($this->mgrUser);
    $this->getJson("/api/v1/employees/{$this->staf->public_id}")->assertOk()->assertJsonPath('data.nik_ktp', '****0009');

    Sanctum::actingAs($this->hr);
    $this->getJson("/api/v1/employees/{$this->staf->public_id}")->assertOk()
        ->assertJsonPath('data.nik_ktp', '3201010101010009')
        ->assertJsonMissingPath('data.nik_ktp_enc')
        ->assertJsonPath('data.position.code', $this->staf->assignments()->first()->position->code);
});

it('returns 404 for employees outside scope (IDOR)', function () {
    Sanctum::actingAs($this->mgrUser);
    $this->getJson("/api/v1/employees/{$this->other->public_id}")->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
    $this->getJson("/api/v1/employees/{$this->other->public_id}/supervisor")->assertNotFound();
    $this->getJson('/api/v1/employees/not-a-uuid')->assertNotFound();

    Sanctum::actingAs($this->stafUser);
    $this->getJson("/api/v1/employees/{$this->mgr->public_id}")->assertNotFound();
});

it('creates an employee with encrypted NIK and audit log', function () {
    Sanctum::actingAs($this->hr);

    $id = $this->postJson('/api/v1/employees', employeePayload())->assertCreated()
        ->assertJsonPath('data.status', 'ACTIVE')
        ->assertJsonPath('data.nik_ktp', '3201010101010001')
        ->json('data.id');

    $emp = Employee::query()->where('public_id', $id)->firstOrFail();
    $raw = DB::table('employees')->where('id', $emp->id)->first();
    expect($raw->nik_ktp_enc)->not->toContain('3201010101010001')
        ->and($emp->nik_ktp_enc)->toBe('3201010101010001')
        ->and($raw->nik_ktp_hash)->toBe(Employee::hashNik('3201010101010001'))
        ->and(Activity::query()->where('event', 'employee.created')->where('subject_id', $emp->id)->exists())->toBeTrue();
});

it('validates employee creation', function () {
    Sanctum::actingAs($this->hr);
    Employee::factory()->create(['nik_ktp_hash' => Employee::hashNik('3201010101010001')]);

    $this->postJson('/api/v1/employees', [])->assertStatus(422)
        ->assertJsonValidationErrors(['employee_number', 'full_name', 'employment_type', 'join_date'], 'error.details');
    $this->postJson('/api/v1/employees', employeePayload())->assertStatus(422)->assertJsonValidationErrors(['nik_ktp'], 'error.details');
    $this->postJson('/api/v1/employees', employeePayload(['nik_ktp' => '123', 'employee_number' => $this->staf->employee_number, 'status' => 'ACTIVE']))
        ->assertStatus(422)->assertJsonValidationErrors(['nik_ktp', 'employee_number', 'status'], 'error.details');
});

it('forbids create and update to managers', function () {
    Sanctum::actingAs($this->mgrUser);
    $this->postJson('/api/v1/employees', employeePayload())->assertForbidden();
    $this->patchJson("/api/v1/employees/{$this->staf->public_id}", ['full_name' => 'X'])->assertForbidden();
});

it('updates an employee and logs sensitive field changes without values', function () {
    Sanctum::actingAs($this->hr);
    $this->patchJson("/api/v1/employees/{$this->staf->public_id}", ['phone' => '0812', 'bank_account' => '99887766'])
        ->assertOk()->assertJsonPath('data.phone', '0812')->assertJsonPath('data.bank_account', '99887766');

    $log = Activity::query()->where('event', 'employee.sensitive_updated')->sole();
    expect($log->properties['fields'])->toBe(['bank_account'])
        ->and(json_encode($log->properties))->not->toContain('99887766');
});

it('deactivates without deleting and requires end_date', function () {
    userWithRole('super_admin'); // sistem selalu punya super admin aktif (user karyawan ikut dinonaktifkan)
    Sanctum::actingAs($this->hr);
    $url = "/api/v1/employees/{$this->staf->public_id}";
    $this->patchJson($url, ['status' => 'INACTIVE'])->assertStatus(422)->assertJsonValidationErrors(['end_date'], 'error.details');
    $this->patchJson($url, ['status' => 'INACTIVE', 'end_date' => '2026-12-31'])->assertOk()->assertJsonPath('data.status', 'INACTIVE');

    expect(Employee::query()->whereKey($this->staf->id)->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'employee.status_changed')->exists())->toBeTrue();
});

it('resolves the supervisor for self and in-scope viewers', function () {
    Sanctum::actingAs($this->stafUser);
    $this->getJson("/api/v1/employees/{$this->staf->public_id}/supervisor")->assertOk()
        ->assertJsonPath('data.id', $this->mgr->public_id)
        ->assertJsonMissingPath('data.nik_ktp');

    Sanctum::actingAs($this->mgrUser);
    $this->getJson("/api/v1/employees/{$this->mgr->public_id}/supervisor")->assertOk()->assertJsonPath('data', null);
});
