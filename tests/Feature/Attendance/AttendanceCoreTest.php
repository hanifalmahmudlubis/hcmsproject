<?php

use App\Domain\Attendance\Actions\RecordAttendance;
use App\Domain\Attendance\Enums\AttendanceStatus as S;
use App\Domain\Attendance\Enums\LocationStatus;
use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Models\Holiday;
use App\Domain\Attendance\Models\WorkLocation;
use App\Domain\Attendance\Models\WorkSchedule;
use App\Domain\Attendance\Services\DailyStatusCalculator;
use App\Domain\Attendance\Services\WorkdayCalendar;
use App\Domain\Employee\Models\Employee;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Leave\Models\LeaveType;
use App\Support\Exceptions\DomainError;
use App\Support\Geo;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->office = WorkLocation::factory()->create(['latitude' => -6.9175, 'longitude' => 107.6191, 'radius_m' => 150, 'timezone' => 'Asia/Jakarta']);
    $this->schedule = WorkSchedule::factory()->create(['work_days' => [1, 2, 3, 4, 5], 'start_time' => '07:30', 'end_time' => '16:30', 'late_tolerance_min' => 10]);
    $this->employee = Employee::factory()->create(['work_location_id' => $this->office->id, 'work_schedule_id' => $this->schedule->id]);
    $this->record = app(RecordAttendance::class);
    // ~120 m utara kantor (0.00108° lintang ≈ 120 m)
    $this->near = ['latitude' => -6.91642, 'longitude' => 107.6191, 'accuracy' => 20, 'photo' => UploadedFile::fake()->image('s.jpg')];
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('computes haversine distance in meters', function () {
    expect(Geo::distanceMeters(-6.9175, 107.6191, -6.91642, 107.6191))->toBeBetween(115, 125)
        ->and(Geo::distanceMeters(0, 0, 0, 0))->toBe(0);
});

it('TC-ATT-01 / AC FR-ATT-02: 120 m with accuracy ≤ 50 m is INSIDE_AREA, server time, local date', function () {
    CarbonImmutable::setTestNow('2026-12-21 00:20:00'); // UTC → 07:20 WIB Senin
    $a = $this->record->checkIn($this->employee, $this->near);

    expect($a->location_status)->toBe(LocationStatus::INSIDE_AREA)
        ->and($a->check_in_distance_m)->toBeBetween(115, 125)
        ->and($a->date->toDateString())->toBe('2026-12-21')
        ->and($a->status)->toBe(S::HADIR)
        ->and($a->check_in_at->toIso8601String())->toBe('2026-12-21T00:20:00+00:00');
    Storage::disk('local')->assertExists($a->check_in_photo_path);
});

it('TC-ATT-02: a second check-in the same day returns 409 ALREADY_CHECKED_IN', function () {
    CarbonImmutable::setTestNow('2026-12-21 00:20:00');
    $this->record->checkIn($this->employee, $this->near);
    expect(fn () => $this->record->checkIn($this->employee, $this->near))
        ->toThrow(fn (DomainError $e) => expect([$e->status, $e->errorCode])->toBe([409, 'ALREADY_CHECKED_IN']));
});

it('TC-ATT-03: outside the geofence needs a reason and is flagged', function () {
    CarbonImmutable::setTestNow('2026-12-21 00:20:00');
    $far = [...$this->near, 'latitude' => -6.93];
    expect(fn () => $this->record->checkIn($this->employee, $far))
        ->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('REASON_REQUIRED'));

    $a = $this->record->checkIn($this->employee, [...$far, 'note' => 'Rapat di vendor']);
    expect($a->location_status)->toBe(LocationStatus::OUTSIDE_AREA)->and($a->notes)->toBe('Rapat di vendor');
});

it('blocks outside the geofence when configured', function () {
    config(['hcms.attendance.block_outside_area' => true]);
    expect(fn () => $this->record->checkIn($this->employee, [...$this->near, 'latitude' => -6.93, 'note' => 'x']))
        ->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('OUTSIDE_GEOFENCE'));
});

it('flags poor GPS accuracy instead of silently accepting it', function () {
    $a = $this->record->checkIn($this->employee, [...$this->near, 'accuracy' => 300, 'note' => 'Sinyal lemah']);
    expect($a->location_status)->toBe(LocationStatus::LOW_ACCURACY);
});

it('requires a photo when configured', function () {
    expect(fn () => $this->record->checkIn($this->employee, [...$this->near, 'photo' => null]))
        ->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('PHOTO_REQUIRED'));
});

it('marks late arrivals and early departures', function () {
    CarbonImmutable::setTestNow('2026-12-21 00:50:00'); // 07:50 WIB, toleransi 10 → telat 20
    $a = $this->record->checkIn($this->employee, $this->near);
    expect($a->status)->toBe(S::TELAT)->and($a->late_minutes)->toBe(20);

    CarbonImmutable::setTestNow('2026-12-22 00:25:00');
    $b = $this->record->checkIn($this->employee, $this->near);
    CarbonImmutable::setTestNow('2026-12-22 08:00:00'); // 15:00 WIB, pulang 16:30
    $b = $this->record->checkOut($this->employee, $this->near);
    expect($b->status)->toBe(S::PULANG_CEPAT)->and($b->early_leave_minutes)->toBe(90);
});

it('handles a night shift crossing midnight', function () {
    $this->schedule->update(['start_time' => '22:00', 'end_time' => '06:00']);
    CarbonImmutable::setTestNow('2026-12-21 14:55:00'); // 21:55 WIB Senin
    $this->record->checkIn($this->employee, $this->near);
    CarbonImmutable::setTestNow('2026-12-21 23:05:00'); // 06:05 WIB Selasa
    $a = $this->record->checkOut($this->employee, $this->near);

    expect($a->date->toDateString())->toBe('2026-12-21')->and($a->status)->toBe(S::HADIR)
        ->and(Attendance::count())->toBe(1);
});

it('rejects check-out without an open check-in', function () {
    expect(fn () => $this->record->checkOut($this->employee, $this->near))
        ->toThrow(fn (DomainError $e) => expect($e->errorCode)->toBe('NOT_CHECKED_IN'));
});

it('derives daily status from leave, holidays and absence (idempotent)', function () {
    CarbonImmutable::setTestNow('2026-12-26 03:00:00'); // Sabtu
    $calc = app(DailyStatusCalculator::class);
    Holiday::factory()->create(['date' => '2026-12-25', 'type' => 'NATIONAL']);
    $sick = LeaveType::factory()->create(['code' => 'SICK']);
    LeaveRequest::factory()->create(['employee_id' => $this->employee->id, 'leave_type_id' => $sick->id,
        'start_date' => '2026-12-23', 'end_date' => '2026-12-23', 'status' => 'APPROVED']);

    expect($calc->recompute($this->employee, '2026-12-22')->status)->toBe(S::ALPHA)
        ->and($calc->recompute($this->employee, '2026-12-23')->status)->toBe(S::SAKIT)
        ->and($calc->recompute($this->employee, '2026-12-25')->status)->toBe(S::LIBUR)
        ->and($calc->recompute($this->employee, '2026-12-27')->status)->toBe(S::LIBUR) // Minggu
        ->and($calc->recompute($this->employee, '2026-12-28'))->toBeNull(); // hari kerja yang belum lewat
    $calc->recompute($this->employee, '2026-12-22');
    expect(Attendance::where('date', '2026-12-22')->count())->toBe(1);
});

it('counts workdays using schedule and holidays only via WorkdayCalendar', function () {
    Holiday::factory()->create(['date' => '2026-12-25']);
    expect(app(WorkdayCalendar::class)->countWorkdays($this->schedule, '2026-12-21', '2026-12-27'))->toBe(4);
});

it('marks yesterday via the scheduled command', function () {
    CarbonImmutable::setTestNow('2026-12-22 03:00:00');
    $this->artisan('attendance:mark-daily')->assertSuccessful();
    expect(Attendance::where('employee_id', $this->employee->id)->first()->status)->toBe(S::ALPHA);
});

it('keeps the worst location status across check-in and check-out', function () {
    CarbonImmutable::setTestNow('2026-12-21 00:20:00');
    $this->record->checkIn($this->employee, [...$this->near, 'accuracy' => 300, 'note' => 'GPS lemah']);
    CarbonImmutable::setTestNow('2026-12-21 09:40:00');
    $a = $this->record->checkOut($this->employee, [...$this->near, 'latitude' => -6.93, 'note' => 'Di vendor']);
    expect($a->location_status)->toBe(LocationStatus::OUTSIDE_AREA);
});
