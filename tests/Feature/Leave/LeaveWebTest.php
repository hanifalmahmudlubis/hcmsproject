<?php

use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Leave\Models\LeaveType;
use Carbon\CarbonImmutable;
use Database\Seeders\ApprovalFlowSeeder;
use Database\Seeders\LeaveTypeSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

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
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('opens own leave pages for an employee', function () {
    $this->actingAs($this->user);
    $this->get('/leave-requests')->assertOk()->assertSee(__('Belum ada pengajuan cuti'));
    $this->get('/leave-requests/create')->assertOk()->assertSee('Cuti Tahunan')->assertSee('12 hari');
    $this->get('/leave-balances')->assertOk()->assertSee('Cuti Tahunan');
});

it('forbids own leave pages for a user without an employee record', function () {
    $this->actingAs(userWithRole())->get('/leave-requests')->assertForbidden();
});

it('submits via the web form, shows detail, and cancels', function () {
    $this->actingAs($this->user)->post('/leave-requests', ($this->body)());
    $leave = LeaveRequest::query()->sole();

    $this->get('/leave-requests')->assertOk()->assertSee('Cuti Tahunan')->assertSee(__('Menunggu'));
    $this->get("/leave-requests/{$leave->public_id}")->assertOk()->assertSee('Acara keluarga')->assertSee(__('Batalkan'));

    $this->post("/leave-requests/{$leave->public_id}/cancel")->assertRedirect(route('leave-requests.show', $leave))->assertSessionHas('status');
    expect($leave->fresh()->status->value)->toBe('CANCELLED');
});

it('redirects to the detail page after store and shows domain errors on the form', function () {
    $this->actingAs($this->user)->post('/leave-requests', ($this->body)())
        ->assertRedirect(route('leave-requests.show', LeaveRequest::query()->sole()))->assertSessionHas('status');

    $this->from('/leave-requests/create')->post('/leave-requests', ($this->body)())
        ->assertRedirect('/leave-requests/create')->assertSessionHasErrors('start_date');
    $this->post('/leave-requests', ($this->body)(['reason' => '']))->assertSessionHasErrors('reason');
});

it('lets the atasan view but not cancel; outsiders get 404', function () {
    $this->actingAs($this->user)->post('/leave-requests', ($this->body)());
    $leave = LeaveRequest::query()->sole();

    $this->actingAs($this->team['kasi'][0])->get("/leave-requests/{$leave->public_id}")->assertOk()->assertDontSee(__('Pembatalan'));
    $this->post("/leave-requests/{$leave->public_id}/cancel")->assertForbidden();
    $this->actingAs($this->team['other'][0])->get("/leave-requests/{$leave->public_id}")->assertNotFound();
    $this->get('/leave-requests/x')->assertNotFound();
});

it('serves the attachment only within scope', function () {
    Storage::fake(config('hcms.attendance.photo_disk'));
    $this->actingAs($this->user)->post('/leave-requests', ($this->body)(['attachment' => UploadedFile::fake()->create('surat.pdf', 10, 'application/pdf')]));
    $leave = LeaveRequest::query()->sole();

    $this->get("/leave-requests/{$leave->public_id}/attachment")->assertOk();
    $this->actingAs($this->team['other'][0])->get("/leave-requests/{$leave->public_id}/attachment")->assertNotFound();
});

it('shows the team calendar for the month within scope', function () {
    $this->actingAs($this->user)->post('/leave-requests', ($this->body)());
    LeaveRequest::factory()->create(['employee_id' => $this->team['other'][1]->id, 'start_date' => '2026-12-22', 'end_date' => '2026-12-22']);

    $this->actingAs($this->team['kasi'][0])->get('/leave-calendar?month=2026-12')->assertOk()
        ->assertSee($this->employee->full_name)->assertDontSee($this->team['other'][1]->full_name);
    $this->get('/leave-calendar?month=2027-01')->assertOk()->assertSee(__('Tidak ada cuti tim di bulan ini'));
    $this->get('/leave-calendar?month=bad')->assertSessionHasErrors('month');
    $this->actingAs($this->user)->get('/leave-calendar')->assertForbidden();
});

it('manages leave types (HR): create, update, soft delete', function () {
    $hr = $this->team['hr'][0];
    $this->actingAs($hr)->get('/leave-types')->assertOk()->assertSee('Cuti Tahunan');

    $this->post('/leave-types', ['code' => 'STUDY', 'name' => 'Cuti Belajar', 'max_days_per_request' => 5, 'is_paid' => '1'])
        ->assertRedirect(route('leave-types.index'));
    $type = LeaveType::query()->where('code', 'STUDY')->sole();
    expect($type->is_paid)->toBeTrue()->and($type->deducts_balance)->toBeFalse()->and($type->max_days_per_request)->toBe(5);

    $this->get("/leave-types/{$type->public_id}/edit")->assertOk()->assertSee('Cuti Belajar');
    $this->patch("/leave-types/{$type->public_id}", ['code' => 'STUDY', 'name' => 'Cuti Studi'])->assertRedirect(route('leave-types.index'));
    expect($type->fresh()->name)->toBe('Cuti Studi')->and($type->fresh()->is_paid)->toBeFalse();

    $this->post('/leave-types', ['code' => 'STUDY', 'name' => 'Dobel'])->assertSessionHasErrors('code');
    $this->post('/leave-types', ['code' => 'bad code', 'name' => 'X'])->assertSessionHasErrors('code');

    $this->delete("/leave-types/{$type->public_id}")->assertRedirect(route('leave-types.index'));
    expect(LeaveType::query()->where('code', 'STUDY')->exists())->toBeFalse()
        ->and(LeaveType::withTrashed()->where('code', 'STUDY')->exists())->toBeTrue();
});

it('forbids leave type management without leave.manage', function () {
    $this->actingAs($this->team['kasi'][0])->post('/leave-types', ['code' => 'X', 'name' => 'X'])->assertForbidden();
    $this->delete("/leave-types/{$this->annual->public_id}")->assertForbidden();
});
