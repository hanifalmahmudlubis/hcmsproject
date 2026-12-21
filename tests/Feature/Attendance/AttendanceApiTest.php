<?php

use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Models\WorkLocation;
use App\Domain\Attendance\Models\WorkSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    Storage::fake('local');
    CarbonImmutable::setTestNow('2026-12-21 00:20:00'); // 07:20 WIB, Senin
    $this->team = attendanceTeam();
    [$this->user, $this->employee] = $this->team['staf'];
    $office = WorkLocation::factory()->create(['latitude' => -6.9175, 'longitude' => 107.6191, 'radius_m' => 150]);
    $schedule = WorkSchedule::factory()->create(['start_time' => '07:30', 'end_time' => '16:30', 'late_tolerance_min' => 10]);
    $this->employee->update(['work_location_id' => $office->id, 'work_schedule_id' => $schedule->id]);
    $this->payload = fn (array $o = []) => ['latitude' => -6.91642, 'longitude' => 107.6191, 'accuracy' => 20,
        'photo' => UploadedFile::fake()->image('selfie.jpg'), ...$o];
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('checks in (201) with server time in the location timezone', function () {
    Sanctum::actingAs($this->user);

    $this->post('/api/v1/attendance/check-in', ($this->payload)(['check_in_at' => '2020-01-01T00:00:00Z']), ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.date', '2026-12-21')
        ->assertJsonPath('data.check_in_at', '2026-12-21T07:20:00+07:00')
        ->assertJsonPath('data.location_status', 'INSIDE_AREA')
        ->assertJsonPath('data.status', 'HADIR')
        ->assertJsonMissingPath('data.check_in_photo_path')
        ->assertJson(fn ($json) => $json->has('data.id')->where('data.distance_m', fn ($d) => $d >= 115 && $d <= 125)->etc());

    expect(Attendance::query()->sole()->source->value)->toBe('API');
});

it('returns 409 ALREADY_CHECKED_IN on a second check-in', function () {
    Sanctum::actingAs($this->user);
    $this->post('/api/v1/attendance/check-in', ($this->payload)(), ['Accept' => 'application/json'])->assertCreated();

    $this->post('/api/v1/attendance/check-in', ($this->payload)(), ['Accept' => 'application/json'])
        ->assertStatus(409)->assertJsonPath('error.code', 'ALREADY_CHECKED_IN');
});

it('validates check-in input (422)', function () {
    Sanctum::actingAs($this->user);

    $this->post('/api/v1/attendance/check-in', ['latitude' => 200, 'photo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
        ->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED')
        ->assertJsonValidationErrors(['latitude', 'longitude', 'accuracy', 'photo'], 'error.details');
});

it('rejects photos over 5 MB', function () {
    Sanctum::actingAs($this->user);

    $this->post('/api/v1/attendance/check-in', ($this->payload)(['photo' => UploadedFile::fake()->image('big.jpg')->size(6000)]), ['Accept' => 'application/json'])
        ->assertStatus(422)->assertJsonValidationErrors(['photo'], 'error.details');
});

it('returns 422 REASON_REQUIRED outside the geofence without a note', function () {
    Sanctum::actingAs($this->user);

    $this->post('/api/v1/attendance/check-in', ($this->payload)(['latitude' => -6.93]), ['Accept' => 'application/json'])
        ->assertStatus(422)->assertJsonPath('error.code', 'REASON_REQUIRED');
});

it('checks out (200) and 409 NOT_CHECKED_IN without a check-in', function () {
    Sanctum::actingAs($this->user);
    $this->post('/api/v1/attendance/check-out', ($this->payload)(), ['Accept' => 'application/json'])
        ->assertStatus(409)->assertJsonPath('error.code', 'NOT_CHECKED_IN');

    $this->post('/api/v1/attendance/check-in', ($this->payload)(), ['Accept' => 'application/json'])->assertCreated();
    CarbonImmutable::setTestNow('2026-12-21 09:40:00'); // 16:40 WIB
    $this->post('/api/v1/attendance/check-out', ($this->payload)(), ['Accept' => 'application/json'])
        ->assertOk()->assertJsonPath('data.check_out_at', '2026-12-21T16:40:00+07:00')->assertJsonPath('data.status', 'HADIR');
});

it('forbids check-in for a user without an employee record', function () {
    Sanctum::actingAs(userWithRole());

    $this->post('/api/v1/attendance/check-in', ($this->payload)(), ['Accept' => 'application/json'])->assertForbidden();
});

it('shows today (null before, record after check-in)', function () {
    Sanctum::actingAs($this->user);
    $this->getJson('/api/v1/attendance/today')->assertOk()->assertJsonPath('data', null)->assertJsonPath('meta.server_time', '2026-12-21T07:20:00+07:00');

    $this->post('/api/v1/attendance/check-in', ($this->payload)(), ['Accept' => 'application/json']);
    $this->getJson('/api/v1/attendance/today')->assertOk()->assertJsonPath('data.date', '2026-12-21');
});

it('lists own history by month by default', function () {
    Attendance::factory()->create(['employee_id' => $this->employee->id, 'date' => '2026-12-01']);
    Attendance::factory()->create(['employee_id' => $this->employee->id, 'date' => '2026-11-30']);
    Attendance::factory()->create(['employee_id' => $this->team['other'][1]->id, 'date' => '2026-12-02']);
    Sanctum::actingAs($this->user);

    $this->getJson('/api/v1/attendance?month=2026-12')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.date', '2026-12-01');
    $this->getJson('/api/v1/attendance?month=2026-13')->assertStatus(422);
});

it('IDOR: history of another employee is 404 unless attendance.view and in scope', function () {
    $staf = $this->employee->public_id;
    Attendance::factory()->create(['employee_id' => $this->employee->id, 'date' => '2026-12-01']);

    Sanctum::actingAs($this->team['other'][0]); // karyawan biasa
    $this->getJson("/api/v1/attendance?employee_id=$staf&month=2026-12")->assertNotFound();

    Sanctum::actingAs($this->team['kasi'][0]); // atasan staf
    $this->getJson("/api/v1/attendance?employee_id=$staf&month=2026-12")->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/attendance?employee_id='.$this->team['other'][1]->public_id)->assertNotFound(); // di luar subtree
    $this->getJson('/api/v1/attendance?employee_id=not-a-uuid')->assertNotFound();
});

it('summarises counts per status within the visibleTo scope', function () {
    Attendance::factory()->create(['employee_id' => $this->employee->id, 'date' => '2026-12-01', 'status' => 'HADIR']);
    Attendance::factory()->create(['employee_id' => $this->employee->id, 'date' => '2026-12-02', 'status' => 'TELAT']);
    Attendance::factory()->create(['employee_id' => $this->team['other'][1]->id, 'date' => '2026-12-02', 'status' => 'ALPHA']);

    Sanctum::actingAs($this->team['kasi'][0]);
    $res = $this->getJson('/api/v1/attendance/summary?month=2026-12')->assertOk()->assertJsonPath('meta.month', '2026-12');
    $ids = collect($res->json('data'))->pluck('employee_id');
    expect($ids)->toContain($this->employee->public_id)->not->toContain($this->team['other'][1]->public_id);
    $row = collect($res->json('data'))->firstWhere('employee_id', $this->employee->public_id);
    expect($row['counts'])->toMatchArray(['HADIR' => 1, 'TELAT' => 1, 'ALPHA' => 0]);

    Sanctum::actingAs($this->user);
    $this->getJson('/api/v1/attendance/summary')->assertForbidden();
});
