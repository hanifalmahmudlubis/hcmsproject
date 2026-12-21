<?php

use App\Domain\Leave\Models\LeaveBalance;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Leave\Models\LeaveType;
use Carbon\CarbonImmutable;
use Database\Seeders\ApprovalFlowSeeder;
use Database\Seeders\LeaveTypeSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/../Attendance/helpers.php';

beforeEach(function () {
    $this->seed([ApprovalFlowSeeder::class, LeaveTypeSeeder::class]);
    CarbonImmutable::setTestNow('2026-11-30 05:00:00'); // Senin
    $this->team = attendanceTeam();
    [$this->user, $this->employee] = $this->team['staf'];
    $this->employee->update(['join_date' => '2020-01-01']);
    $this->annual = LeaveType::query()->where('code', 'ANNUAL')->sole();
    $this->body = fn (array $over = []) => $over + [
        'leave_type_id' => $this->annual->public_id, 'start_date' => '2026-12-22', 'end_date' => '2026-12-24', 'reason' => 'Acara keluarga',
    ];
    $this->submitAs = function (array $over = []) {
        Sanctum::actingAs($this->user);

        return $this->postJson('/api/v1/leave-requests', ($this->body)($over))->assertCreated()->json('data.id');
    };
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('lists active leave types by public id', function () {
    LeaveType::query()->where('code', 'UNPAID')->sole()->delete();
    Sanctum::actingAs($this->user);

    $types = $this->getJson('/api/v1/leave-types')->assertOk()->json('data');
    expect($types)->toHaveCount(7)
        ->and(collect($types)->pluck('code'))->not->toContain('UNPAID')
        ->and(collect($types)->firstWhere('code', 'ANNUAL')['id'])->toBe($this->annual->public_id);
});

it('shows own balances, creating them lazily', function () {
    Sanctum::actingAs($this->user);

    $this->getJson('/api/v1/leave-balances')->assertOk()
        ->assertJsonPath('data.0.leave_type.code', 'ANNUAL')->assertJsonPath('data.0.year', 2026)
        ->assertJsonPath('data.0.entitled', 12)->assertJsonPath('data.0.available', 12);
    expect(LeaveBalance::query()->where('employee_id', $this->employee->id)->count())->toBe(1);

    $this->getJson('/api/v1/leave-balances?year=2027')->assertOk()->assertJsonPath('data.0.year', 2027);
    $this->getJson('/api/v1/leave-balances?year=abc')->assertStatus(422);
});

it('creates a leave request (201) and reserves the balance', function () {
    Storage::fake(config('hcms.attendance.photo_disk'));
    Sanctum::actingAs($this->user);

    $res = $this->post('/api/v1/leave-requests', ($this->body)(['attachment' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf')]), ['Accept' => 'application/json'])
        ->assertCreated()->assertJsonPath('data.status', 'PENDING')->assertJsonPath('data.days', 3)
        ->assertJsonPath('data.leave_type.code', 'ANNUAL')->assertJsonPath('data.has_attachment', true)
        ->assertJsonPath('data.approval.status', 'PENDING')->assertJsonPath('data.approval.current_step', 1);

    expect($res->getContent())->not->toContain('leave-attachments')
        ->and(Storage::disk(config('hcms.attendance.photo_disk'))->files('leave-attachments'))->toHaveCount(1)
        ->and(LeaveBalance::query()->where('employee_id', $this->employee->id)->sole()->reserved)->toBe(3);
});

it('validates leave input (422)', function () {
    Sanctum::actingAs($this->user);

    $this->postJson('/api/v1/leave-requests', [])->assertStatus(422)
        ->assertJsonValidationErrors(['leave_type_id', 'start_date', 'end_date', 'reason'], 'error.details');
    $this->postJson('/api/v1/leave-requests', ($this->body)(['leave_type_id' => (string) $this->annual->id]))->assertStatus(422)
        ->assertJsonValidationErrors(['leave_type_id'], 'error.details');
    $this->post('/api/v1/leave-requests', ($this->body)(['attachment' => UploadedFile::fake()->create('x.exe', 10)]), ['Accept' => 'application/json'])
        ->assertStatus(422)->assertJsonValidationErrors(['attachment'], 'error.details');
    $this->postJson('/api/v1/leave-requests', ($this->body)(['end_date' => '2026-12-20']))->assertStatus(422)
        ->assertJsonPath('error.code', 'LEAVE_DATE_INVALID');
});

it('deletes the uploaded file when the submission fails', function () {
    Storage::fake(config('hcms.attendance.photo_disk'));
    ($this->submitAs)();

    $this->post('/api/v1/leave-requests', ($this->body)(['attachment' => UploadedFile::fake()->create('s.pdf', 10, 'application/pdf')]), ['Accept' => 'application/json'])
        ->assertStatus(409);
    expect(Storage::disk(config('hcms.attendance.photo_disk'))->files('leave-attachments'))->toBeEmpty();
});

it('returns 409 for overlapping leave', function () {
    ($this->submitAs)();

    $this->postJson('/api/v1/leave-requests', ($this->body)(['start_date' => '2026-12-24', 'end_date' => '2026-12-28']))
        ->assertStatus(409)->assertJsonPath('error.code', 'LEAVE_OVERLAP');
});

it('forbids submission for a user without an employee record', function () {
    Sanctum::actingAs(userWithRole());
    $this->postJson('/api/v1/leave-requests', ($this->body)())->assertForbidden();
});

it('shows a leave to owner, atasan and HR; 404 for others', function () {
    $id = ($this->submitAs)();

    $this->getJson("/api/v1/leave-requests/$id")->assertOk()->assertJsonPath('data.approval.actions.0.action', 'SUBMIT');
    foreach (['kasi', 'hr'] as $who) {
        Sanctum::actingAs($this->team[$who][0]);
        $this->getJson("/api/v1/leave-requests/$id")->assertOk()->assertJsonPath('data.employee.id', $this->employee->public_id);
    }
    Sanctum::actingAs($this->team['other'][0]);
    $this->getJson("/api/v1/leave-requests/$id")->assertNotFound();
    $this->getJson('/api/v1/leave-requests/x')->assertNotFound();
});

it('lists own leaves; scope=team lists subordinates for the atasan', function () {
    ($this->submitAs)();
    LeaveRequest::factory()->create(['employee_id' => $this->team['other'][1]->id]);

    $this->getJson('/api/v1/leave-requests')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/leave-requests?scope=team')->assertOk()->assertJsonCount(1, 'data'); // staf: hanya dirinya

    Sanctum::actingAs($this->team['kasi'][0]);
    $this->getJson('/api/v1/leave-requests')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/leave-requests?scope=team')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.employee.id', $this->employee->public_id);
    $this->getJson('/api/v1/leave-requests?scope=all')->assertStatus(422);
});

it('cancels: owner only (atasan 403, outsider 404) and releases the reserve', function () {
    $id = ($this->submitAs)();

    Sanctum::actingAs($this->team['other'][0]);
    $this->postJson("/api/v1/leave-requests/$id/cancel")->assertNotFound();
    Sanctum::actingAs($this->team['kasi'][0]);
    $this->postJson("/api/v1/leave-requests/$id/cancel")->assertForbidden();

    Sanctum::actingAs($this->user);
    $this->postJson("/api/v1/leave-requests/$id/cancel", ['note' => 'Batal acara'])->assertOk()
        ->assertJsonPath('data.status', 'CANCELLED')->assertJsonPath('data.approval.status', 'CANCELLED');
    expect(LeaveBalance::query()->where('employee_id', $this->employee->id)->sole()->reserved)->toBe(0);
    $this->postJson("/api/v1/leave-requests/$id/cancel")->assertStatus(409)->assertJsonPath('error.code', 'APPROVAL_INVALID_STATE'); // sudah final
});
