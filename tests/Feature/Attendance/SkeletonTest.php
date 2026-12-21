<?php

use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Models\AttendanceCorrection;
use App\Domain\Attendance\Models\Holiday;
use App\Domain\Attendance\Models\WorkLocation;
use App\Domain\Attendance\Policies\AttendancePolicy;
use Illuminate\Support\Facades\Gate;

// Stub 501 / halaman "Dalam pengembangan" Tahap 1 sudah digantikan Tahap 4 — lihat AttendanceApiTest,
// AttendanceWebTest, AttendanceMasterTest, AttendanceCorrectionTest.

it('creates attendance models from factories', function () {
    expect(Holiday::factory()->create()->exists)->toBeTrue()
        ->and(WorkLocation::factory()->create()->exists)->toBeTrue()
        ->and(Attendance::factory()->create()->exists)->toBeTrue()
        ->and(AttendanceCorrection::factory()->create()->exists)->toBeTrue();
});

it('discovers attendance policies', function () {
    expect(Gate::getPolicyFor(Attendance::class))->toBeInstanceOf(AttendancePolicy::class);
});
