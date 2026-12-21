<?php

use App\Domain\Approval\Enums\ApprovalActionType as Act;
use App\Domain\Approval\Enums\ApprovalStatus;
use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Attendance\Enums\CorrectionStatus;
use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Models\AttendanceCorrection;
use App\Domain\Attendance\Models\WorkLocation;
use App\Domain\Attendance\Models\WorkSchedule;
use Carbon\CarbonImmutable;
use Database\Seeders\ApprovalFlowSeeder;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed(ApprovalFlowSeeder::class); // ATTENDANCE_CORRECTION: atasan langsung → HR
    CarbonImmutable::setTestNow('2026-12-21 05:00:00'); // Senin 12:00 WIB
    $this->team = attendanceTeam();
    [$this->user, $this->employee] = $this->team['staf'];
    $this->employee->update([
        'work_location_id' => WorkLocation::factory()->create(['timezone' => 'Asia/Jakarta'])->id,
        'work_schedule_id' => WorkSchedule::factory()->create(['start_time' => '07:30', 'end_time' => '16:30', 'late_tolerance_min' => 10])->id,
    ]);
    $this->approvals = app(ApprovalService::class);
    $this->approveAll = function (string $correctionId): ApprovalRequest {
        $req = AttendanceCorrection::query()->where('public_id', $correctionId)->sole()->approvalRequest;
        expect($req->current_approver_id)->toBe($this->team['kasi'][0]->id); // atasan langsung dulu
        $req = $this->approvals->act($req, $this->team['kasi'][0], Act::APPROVE);

        return $this->approvals->act($req, $this->team['hr'][0], Act::APPROVE);
    };
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('runs the full flow: submit → atasan → HR approves → attendance updated & status recomputed', function () {
    $att = Attendance::factory()->create(['employee_id' => $this->employee->id, 'date' => '2026-12-18',
        'check_in_at' => '2026-12-18 00:50:00+00', 'check_out_at' => null, 'status' => 'TELAT']); // 07:50 WIB, lupa pulang
    Sanctum::actingAs($this->user);

    $id = $this->postJson('/api/v1/attendance-corrections', ['date' => '2026-12-18', 'requested_out' => '16:00', 'reason' => 'Lupa check-out'])
        ->assertCreated()->assertJsonPath('data.status', 'PENDING')
        ->assertJsonPath('data.requested_out', '2026-12-18T16:00:00+07:00')->assertJsonPath('data.requested_in', null)
        ->json('data.id');

    expect(($this->approveAll)($id)->status)->toBe(ApprovalStatus::APPROVED);
    $att->refresh();
    $correction = AttendanceCorrection::query()->sole();
    expect($att->check_in_at->toIso8601String())->toBe('2026-12-18T00:50:00+00:00') // jam masuk lama dipertahankan
        ->and($att->check_out_at->toIso8601String())->toBe('2026-12-18T09:00:00+00:00')
        ->and($att->status->value)->toBe('TELAT') // telat 20 menit tetap dihitung ulang
        ->and($att->early_leave_minutes)->toBe(30)
        ->and($correction->status)->toBe(CorrectionStatus::APPROVED)
        ->and($correction->attendance_id)->toBe($att->id);
});

it('creates the attendance row when the employee forgot both punches', function () {
    Sanctum::actingAs($this->user);
    $id = $this->postJson('/api/v1/attendance-corrections', ['date' => '2026-12-18', 'requested_in' => '07:25', 'requested_out' => '16:35', 'reason' => 'Lupa absen'])
        ->assertCreated()->json('data.id');

    ($this->approveAll)($id);
    $att = Attendance::query()->where('employee_id', $this->employee->id)->sole();
    expect($att->date->toDateString())->toBe('2026-12-18')->and($att->status->value)->toBe('HADIR')
        ->and($att->check_in_at->toIso8601String())->toBe('2026-12-18T00:25:00+00:00');
});

it('treats out < in as a night shift ending the next day', function () {
    Sanctum::actingAs($this->user);
    $this->postJson('/api/v1/attendance-corrections', ['date' => '2026-12-18', 'requested_in' => '22:00', 'requested_out' => '06:00', 'reason' => 'Shift malam'])
        ->assertCreated()->assertJsonPath('data.requested_out', '2026-12-19T06:00:00+07:00');
});

it('mirrors rejection on the correction status and leaves attendance alone', function () {
    Sanctum::actingAs($this->user);
    $id = $this->postJson('/api/v1/attendance-corrections', ['date' => '2026-12-18', 'requested_in' => '07:25', 'reason' => 'x'])->json('data.id');
    $req = AttendanceCorrection::query()->where('public_id', $id)->sole()->approvalRequest;

    $this->approvals->act($req, $this->team['kasi'][0], Act::REJECT, 'Tidak ada bukti');
    expect(AttendanceCorrection::query()->sole()->status)->toBe(CorrectionStatus::REJECTED)
        ->and(Attendance::query()->count())->toBe(0);
});

it('returns 409 for a duplicate pending correction on the same date', function () {
    Sanctum::actingAs($this->user);
    $body = ['date' => '2026-12-18', 'requested_in' => '07:25', 'reason' => 'Lupa'];
    $this->postJson('/api/v1/attendance-corrections', $body)->assertCreated();

    $this->postJson('/api/v1/attendance-corrections', $body)->assertStatus(409)->assertJsonPath('error.code', 'CORRECTION_ALREADY_PENDING');
    $this->postJson('/api/v1/attendance-corrections', [...$body, 'date' => '2026-12-17'])->assertCreated(); // tanggal lain boleh
});

it('validates correction input', function () {
    Sanctum::actingAs($this->user);

    $this->postJson('/api/v1/attendance-corrections', ['date' => '2026-12-18'])->assertStatus(422)
        ->assertJsonValidationErrors(['reason', 'requested_in', 'requested_out'], 'error.details');
    $this->postJson('/api/v1/attendance-corrections', ['date' => '2026-12-22', 'requested_in' => '07:00', 'reason' => 'x'])->assertStatus(422)
        ->assertJsonValidationErrors(['date'], 'error.details');
    $this->postJson('/api/v1/attendance-corrections', ['date' => '2026-12-21', 'requested_out' => '17:00', 'reason' => 'x'])->assertStatus(422)
        ->assertJsonPath('error.code', 'CORRECTION_TIME_INVALID'); // jam pulang belum terjadi
    $this->postJson('/api/v1/attendance-corrections', ['date' => '2026-12-18', 'requested_in' => '7am', 'reason' => 'x'])->assertStatus(422);
});

it('forbids corrections for a user without an employee record', function () {
    Sanctum::actingAs(userWithRole());
    $this->postJson('/api/v1/attendance-corrections', ['date' => '2026-12-18', 'requested_in' => '07:25', 'reason' => 'x'])->assertForbidden();
});

it('submits via the web form and lists own corrections only', function () {
    $this->actingAs($this->user)->post('/attendance-corrections', ['date' => '2026-12-18', 'requested_in' => '07:25', 'reason' => 'Lupa absen pagi'])
        ->assertRedirect(route('attendance-corrections.index'))->assertSessionHas('status');
    $this->post('/attendance-corrections', ['date' => '2026-12-18', 'requested_in' => '07:25', 'reason' => 'Lagi'])->assertSessionHasErrors('date');
    AttendanceCorrection::factory()->create(['employee_id' => $this->team['other'][1]->id, 'reason' => 'Rahasia orang lain']);

    $this->get('/attendance-corrections')->assertOk()->assertSee('Lupa absen pagi')->assertSee(__('Menunggu'))->assertDontSee('Rahasia orang lain');
});
