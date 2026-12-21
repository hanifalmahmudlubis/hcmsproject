<?php

use App\Domain\Permission\Models\PermissionRequest;
use Carbon\CarbonImmutable;
use Database\Seeders\ApprovalFlowSeeder;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/../Attendance/helpers.php';

beforeEach(function () {
    $this->seed(ApprovalFlowSeeder::class); // PERMISSION: atasan langsung
    CarbonImmutable::setTestNow('2026-12-21 03:00:00'); // Senin 10:00 WIB
    $this->team = attendanceTeam();
    [$this->user, $this->employee] = $this->team['staf'];
    $this->body = fn (array $over = []) => $over + [
        'type' => 'PERSONAL', 'date' => '2026-12-21', 'start_time' => '14:00', 'end_time' => '16:00', 'reason' => 'Urusan bank', 'destination' => 'Bank BRI',
    ];
    $this->submitAs = function (array $over = []) {
        Sanctum::actingAs($this->user);

        return $this->postJson('/api/v1/permission-requests', ($this->body)($over))->assertCreated()->json('data.id');
    };
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('creates a permission request (201)', function () {
    Sanctum::actingAs($this->user);

    $this->postJson('/api/v1/permission-requests', ($this->body)())->assertCreated()
        ->assertJsonPath('data.status', 'PENDING')->assertJsonPath('data.type', 'PERSONAL')
        ->assertJsonPath('data.start_time', '14:00')->assertJsonPath('data.end_time', '16:00')
        ->assertJsonPath('data.destination', 'Bank BRI')
        ->assertJsonPath('data.approval.current_approver', $this->team['kasi'][0]->name);
});

it('validates permission input (422)', function () {
    Sanctum::actingAs($this->user);

    $this->postJson('/api/v1/permission-requests', [])->assertStatus(422)
        ->assertJsonValidationErrors(['type', 'date', 'start_time', 'end_time', 'reason'], 'error.details');
    $this->postJson('/api/v1/permission-requests', ($this->body)(['type' => 'HOLIDAY', 'start_time' => '2pm', 'reason' => str_repeat('a', 501)]))
        ->assertStatus(422)->assertJsonValidationErrors(['type', 'start_time', 'reason'], 'error.details');
    $this->postJson('/api/v1/permission-requests', ($this->body)(['end_time' => '13:00']))->assertStatus(422)
        ->assertJsonPath('error.code', 'PERMISSION_TIME_INVALID');
});

it('returns 409 for overlapping permission hours', function () {
    ($this->submitAs)();

    $this->postJson('/api/v1/permission-requests', ($this->body)(['start_time' => '15:00', 'end_time' => '17:00']))
        ->assertStatus(409)->assertJsonPath('error.code', 'PERMISSION_OVERLAP');
});

it('shows to owner and atasan, 404 to others; scope=team for the atasan', function () {
    $id = ($this->submitAs)();
    PermissionRequest::factory()->create(['employee_id' => $this->team['other'][1]->id]);

    $this->getJson("/api/v1/permission-requests/$id")->assertOk()->assertJsonPath('data.approval.actions.0.action', 'SUBMIT');
    $this->getJson('/api/v1/permission-requests')->assertOk()->assertJsonCount(1, 'data');

    Sanctum::actingAs($this->team['kasi'][0]);
    $this->getJson("/api/v1/permission-requests/$id")->assertOk();
    $this->getJson('/api/v1/permission-requests?scope=team')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);

    Sanctum::actingAs($this->team['other'][0]);
    $this->getJson("/api/v1/permission-requests/$id")->assertNotFound();
});

it('cancels: owner only (atasan 403, outsider 404)', function () {
    $id = ($this->submitAs)();

    Sanctum::actingAs($this->team['other'][0]);
    $this->postJson("/api/v1/permission-requests/$id/cancel")->assertNotFound();
    Sanctum::actingAs($this->team['kasi'][0]);
    $this->postJson("/api/v1/permission-requests/$id/cancel")->assertForbidden();
    Sanctum::actingAs($this->user);
    $this->postJson("/api/v1/permission-requests/$id/cancel", ['note' => 'Tidak jadi'])->assertOk()->assertJsonPath('data.status', 'CANCELLED');
});

it('forbids submission for a user without an employee record', function () {
    Sanctum::actingAs(userWithRole());
    $this->postJson('/api/v1/permission-requests', ($this->body)())->assertForbidden();
});

it('runs the web flow: pages, store, errors, cancel', function () {
    $this->actingAs($this->user);
    $this->get('/permission-requests')->assertOk()->assertSee(__('Belum ada pengajuan izin'));
    $this->get('/permission-requests/create')->assertOk()->assertSee(__('Keperluan Pribadi'));

    $this->post('/permission-requests', ($this->body)())->assertRedirect(route('permission-requests.show', PermissionRequest::query()->sole()));
    $permission = PermissionRequest::query()->sole();
    $this->from('/permission-requests/create')->post('/permission-requests', ($this->body)())->assertSessionHasErrors('start_time');
    $this->post('/permission-requests', ($this->body)(['end_time' => '13:00']))->assertSessionHasErrors('end_time');

    $this->get('/permission-requests')->assertOk()->assertSee('Urusan bank');
    $this->get("/permission-requests/{$permission->public_id}")->assertOk()->assertSee('Bank BRI')->assertSee(__('Batalkan'));
    $this->post("/permission-requests/{$permission->public_id}/cancel")->assertRedirect(route('permission-requests.show', $permission));
    expect($permission->fresh()->status->value)->toBe('CANCELLED');

    $this->actingAs($this->team['kasi'][0])->get("/permission-requests/{$permission->public_id}")->assertOk();
    $this->actingAs($this->team['other'][0])->get("/permission-requests/{$permission->public_id}")->assertNotFound();
    $this->get('/permission-requests/x')->assertNotFound();
    $this->actingAs(userWithRole())->get('/permission-requests')->assertForbidden();
});
