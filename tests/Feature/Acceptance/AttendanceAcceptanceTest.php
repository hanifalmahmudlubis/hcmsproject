<?php

use App\Domain\Attendance\Models\WorkLocation;
use App\Domain\Attendance\Models\WorkSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/../Attendance/helpers.php';

afterEach(fn () => CarbonImmutable::setTestNow());

/** docs/12 §3 E2E #1: login → check-in dalam geofence → check-out → rekap menampilkan HADIR (token asli, bukan actingAs). */
it('E2E #1: login → check-in inside geofence → check-out → the monthly summary shows HADIR', function () {
    Storage::fake('local');
    CarbonImmutable::setTestNow('2026-12-21 00:20:00'); // 07:20 WIB, Senin
    $team = attendanceTeam();
    [$user, $employee] = $team['staf'];
    $user->update(['password' => 'rahasia-123']);
    $employee->update([
        'work_location_id' => WorkLocation::factory()->create(['latitude' => -6.9175, 'longitude' => 107.6191, 'radius_m' => 150])->id,
        'work_schedule_id' => WorkSchedule::factory()->create(['start_time' => '07:30', 'end_time' => '16:30', 'late_tolerance_min' => 10])->id,
    ]);
    $photo = fn () => UploadedFile::fake()->image('selfie.jpg');
    $point = ['latitude' => -6.91642, 'longitude' => 107.6191, 'accuracy' => 20]; // ±120 m dari kantor

    $token = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'rahasia-123', 'device_name' => 'e2e'])->assertOk()->json('data.token');
    $as = fn (string $t) => ['Authorization' => "Bearer $t", 'Accept' => 'application/json'];

    $this->post('/api/v1/attendance/check-in', $point + ['photo' => $photo()], $as($token))
        ->assertCreated()->assertJsonPath('data.location_status', 'INSIDE_AREA')->assertJsonPath('data.status', 'HADIR');

    CarbonImmutable::setTestNow('2026-12-21 09:40:00'); // 16:40 WIB
    $this->post('/api/v1/attendance/check-out', $point + ['photo' => $photo()], $as($token))
        ->assertOk()->assertJsonPath('data.status', 'HADIR');

    $managerUser = $team['kasi'][0];
    $managerUser->update(['password' => 'rahasia-123']);
    $mgrToken = $this->postJson('/api/v1/auth/login', ['email' => $managerUser->email, 'password' => 'rahasia-123', 'device_name' => 'e2e'])->json('data.token');
    app('auth')->forgetGuards(); // beda pengguna dalam satu proses test
    $row = collect($this->getJson('/api/v1/attendance/summary?month=2026-12', $as($mgrToken))->assertOk()->json('data'))->firstWhere('employee_id', $employee->public_id);
    expect($row['counts']['HADIR'])->toBe(1);
});
