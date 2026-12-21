<?php

use App\Domain\Overtime\Models\OvertimeRequest;
use Carbon\CarbonImmutable;
use Database\Seeders\ApprovalFlowSeeder;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/../Attendance/helpers.php';

beforeEach(function () {
    $this->seed(ApprovalFlowSeeder::class); // OVERTIME: atasan langsung
    CarbonImmutable::setTestNow('2026-12-21 02:00:00'); // Senin 09:00 WIB
    $this->team = attendanceTeam();
    [$this->user, $this->employee] = $this->team['staf'];
    $this->body = fn (array $over = []) => $over + ['date' => '2026-12-21', 'start_time' => '17:00', 'end_time' => '19:00', 'reason' => 'Closing laporan'];
    $this->submitAs = function (array $over = []) {
        Sanctum::actingAs($this->user);

        return $this->postJson('/api/v1/overtime-requests', ($this->body)($over))->assertCreated()->json('data.id');
    };
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('creates an overtime request (201) with times in the work location timezone', function () {
    Sanctum::actingAs($this->user);

    $this->postJson('/api/v1/overtime-requests', ($this->body)())->assertCreated()
        ->assertJsonPath('data.status', 'PENDING')->assertJsonPath('data.planned_minutes', 120)
        ->assertJsonPath('data.actual_minutes', null)->assertJsonPath('data.is_holiday', false)
        ->assertJsonPath('data.approval.current_approver', $this->team['kasi'][0]->name)
        ->assertJsonStructure(['data' => ['id', 'date', 'planned_start', 'planned_end', 'reason', 'created_at']]);
});

it('validates overtime input (422) and domain rules', function () {
    Sanctum::actingAs($this->user);

    $this->postJson('/api/v1/overtime-requests', [])->assertStatus(422)
        ->assertJsonValidationErrors(['date', 'start_time', 'end_time', 'reason'], 'error.details');
    $this->postJson('/api/v1/overtime-requests', ($this->body)(['start_time' => '5pm', 'reason' => str_repeat('a', 501)]))
        ->assertStatus(422)->assertJsonValidationErrors(['start_time', 'reason'], 'error.details');
    $this->postJson('/api/v1/overtime-requests', ($this->body)(['date' => '2026-12-20']))->assertStatus(422)
        ->assertJsonPath('error.code', 'OVERTIME_DATE_PAST');
    $this->postJson('/api/v1/overtime-requests', ($this->body)(['start_time' => '16:30', 'end_time' => '23:00']))->assertStatus(422)
        ->assertJsonPath('error.code', 'OVERTIME_DAILY_LIMIT');
});

it('returns 409 for overlapping overtime and 403 when the position is not eligible', function () {
    ($this->submitAs)();
    $this->postJson('/api/v1/overtime-requests', ($this->body)(['start_time' => '18:00', 'end_time' => '20:00']))
        ->assertStatus(409)->assertJsonPath('error.code', 'OVERTIME_OVERLAP');

    $this->employee->assignments()->first()->position->update(['overtime_eligible' => false]);
    $this->postJson('/api/v1/overtime-requests', ($this->body)(['date' => '2026-12-22']))
        ->assertForbidden()->assertJsonPath('error.code', 'OVERTIME_NOT_ELIGIBLE');
});

it('shows to owner and atasan, 404 to others; scope=team for the atasan', function () {
    $id = ($this->submitAs)();
    OvertimeRequest::factory()->create(['employee_id' => $this->team['other'][1]->id]);

    $this->getJson("/api/v1/overtime-requests/$id")->assertOk()->assertJsonPath('data.approval.actions.0.action', 'SUBMIT');
    $this->getJson('/api/v1/overtime-requests')->assertOk()->assertJsonCount(1, 'data');

    Sanctum::actingAs($this->team['kasi'][0]);
    $this->getJson("/api/v1/overtime-requests/$id")->assertOk();
    $this->getJson('/api/v1/overtime-requests?scope=team')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
    $this->getJson('/api/v1/overtime-requests?scope=bogus')->assertStatus(422);

    Sanctum::actingAs($this->team['other'][0]);
    $this->getJson("/api/v1/overtime-requests/$id")->assertNotFound();
});

it('cancels: owner only (atasan 403, outsider 404), a second cancel conflicts', function () {
    $id = ($this->submitAs)();

    Sanctum::actingAs($this->team['other'][0]);
    $this->postJson("/api/v1/overtime-requests/$id/cancel")->assertNotFound();
    Sanctum::actingAs($this->team['kasi'][0]);
    $this->postJson("/api/v1/overtime-requests/$id/cancel")->assertForbidden();
    Sanctum::actingAs($this->user);
    $this->postJson("/api/v1/overtime-requests/$id/cancel", ['note' => 'Tidak jadi'])->assertOk()->assertJsonPath('data.status', 'CANCELLED');
    $this->postJson("/api/v1/overtime-requests/$id/cancel")->assertStatus(409);
});

it('forbids submission for a user without an employee record', function () {
    Sanctum::actingAs(userWithRole());
    $this->postJson('/api/v1/overtime-requests', ($this->body)())->assertForbidden();
});

it('runs the web flow: pages, store, errors, cancel', function () {
    $this->actingAs($this->user);
    $this->get('/overtime-requests')->assertOk()->assertSee(__('Belum ada pengajuan lembur'));
    $this->get('/overtime-requests/create')->assertOk()->assertSee('4 jam per hari');

    $this->post('/overtime-requests', ($this->body)())->assertRedirect(route('overtime-requests.show', OvertimeRequest::query()->sole()));
    $overtime = OvertimeRequest::query()->sole();
    $this->from('/overtime-requests/create')->post('/overtime-requests', ($this->body)())->assertSessionHasErrors('date'); // overlap
    $this->post('/overtime-requests', ($this->body)(['date' => '2026-12-20']))->assertSessionHasErrors('date');
    $this->post('/overtime-requests', [])->assertSessionHasErrors(['date', 'start_time', 'end_time', 'reason']);

    $this->get('/overtime-requests')->assertOk()->assertSee('17:00–19:00');
    $this->get("/overtime-requests/{$overtime->public_id}")->assertOk()->assertSee('Closing laporan')->assertSee(__('Batalkan'));
    $this->post("/overtime-requests/{$overtime->public_id}/cancel")->assertRedirect(route('overtime-requests.show', $overtime));
    expect($overtime->fresh()->status->value)->toBe('CANCELLED');

    $this->actingAs($this->team['kasi'][0])->get("/overtime-requests/{$overtime->public_id}")->assertOk();
    $this->actingAs($this->team['other'][0])->get("/overtime-requests/{$overtime->public_id}")->assertNotFound();
    $this->get('/overtime-requests/x')->assertNotFound();
    $this->actingAs(userWithRole())->get('/overtime-requests')->assertForbidden();
});
