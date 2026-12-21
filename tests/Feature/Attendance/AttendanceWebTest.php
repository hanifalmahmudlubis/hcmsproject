<?php

use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Models\WorkLocation;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    Storage::fake('local');
    CarbonImmutable::setTestNow('2026-12-21 00:20:00');
    $this->team = attendanceTeam();
    [$this->user, $this->employee] = $this->team['staf'];
    $office = WorkLocation::factory()->create(['latitude' => -6.9175, 'longitude' => 107.6191, 'radius_m' => 150]);
    $this->employee->update(['work_location_id' => $office->id]);
    $this->payload = fn (array $o = []) => ['latitude' => -6.91642, 'longitude' => 107.6191, 'accuracy' => 20,
        'photo' => UploadedFile::fake()->image('selfie.jpg'), ...$o];
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('renders the mobile check-in page with geolocation + camera capture', function () {
    $this->actingAs($this->user)->get('/attendance/check-in')->assertOk()
        ->assertSee('enableHighAccuracy', false)->assertSee('capture="user"', false)
        ->assertSee(route('attendance.check-in.store'), false)->assertSee('07:20');
});

it('forbids the check-in page for a user without an employee record', function () {
    $this->actingAs(userWithRole())->get('/attendance/check-in')->assertForbidden();
});

it('checks in via the web form and flashes the server time', function () {
    $this->actingAs($this->user)->post('/attendance/check-in', ($this->payload)())
        ->assertRedirect(route('attendance.check-in'))->assertSessionHas('status', __('Check-in tercatat pukul :time.', ['time' => '07:20']));

    $this->get('/attendance/check-in')->assertSee(route('attendance.check-out.store'), false);
    $this->post('/attendance/check-out', ($this->payload)())->assertRedirect(route('attendance.check-in'))->assertSessionHasNoErrors();
});

it('asks for a reason when outside the area and keeps the note field', function () {
    $this->actingAs($this->user)->post('/attendance/check-in', ($this->payload)(['latitude' => -6.93]))
        ->assertRedirect(route('attendance.check-in'))->assertSessionHasErrors('note');
    expect(Attendance::query()->count())->toBe(0);
});

it('reports a second check-in as an error, not a crash', function () {
    $this->actingAs($this->user)->post('/attendance/check-in', ($this->payload)());
    $this->post('/attendance/check-in', ($this->payload)())->assertSessionHasErrors('attendance');
});

it('shows missing GPS as a validation error', function () {
    $this->actingAs($this->user)->post('/attendance/check-in', ['photo' => UploadedFile::fake()->image('s.jpg')])
        ->assertSessionHasErrors(['latitude', 'longitude', 'accuracy']);
});

it('renders own history and corrections pages', function () {
    Attendance::factory()->create(['employee_id' => $this->employee->id, 'date' => '2026-12-01', 'status' => 'TELAT']);

    $this->actingAs($this->user)->get('/attendance?month=2026-12')->assertOk()->assertSee(__('Telat'));
    $this->get('/attendance-corrections')->assertOk();
    $this->get('/attendance-corrections/create')->assertOk();
});

it('streams the photo only to the owner or an in-scope attendance.view user', function () {
    $this->actingAs($this->user)->post('/attendance/check-in', ($this->payload)());
    $a = Attendance::query()->sole();
    $url = route('attendance.photo', [$a->public_id, 'in']);

    expect($a->check_in_photo_path)->not->toBeNull()
        ->and(file_exists(public_path($a->check_in_photo_path)))->toBeFalse()
        ->and(file_exists(public_path('storage/'.$a->check_in_photo_path)))->toBeFalse();
    Storage::disk('local')->assertExists($a->check_in_photo_path);

    $this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $this->actingAs($this->team['kasi'][0])->get($url)->assertOk();
    $this->actingAs($this->team['other'][0])->get($url)->assertNotFound();
    $this->actingAs($this->user)->get(route('attendance.photo', [$a->public_id, 'out']))->assertNotFound();
    $this->get('/attendance/not-a-uuid/photo/in')->assertNotFound();
});

it('exports the summary as CSV with formula-injection escaping', function () {
    $this->employee->update(['full_name' => '=HYPERLINK("http://x")']);
    Attendance::factory()->create(['employee_id' => $this->employee->id, 'date' => '2026-12-03', 'status' => 'HADIR']);

    $csv = $this->actingAs($this->team['kasi'][0])->get('/attendance/summary/export?month=2026-12')
        ->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->streamedContent();

    expect($csv)->toContain("'=HYPERLINK")->not->toContain(',"=HYPERLINK')
        ->and($csv)->not->toContain($this->team['other'][1]->full_name);
});

it('renders the summary page for managers and forbids employees', function () {
    $this->actingAs($this->team['kasi'][0])->get('/attendance/summary?month=2026-12')->assertOk()->assertSee($this->employee->full_name);
    $this->actingAs($this->user)->get('/attendance/summary')->assertForbidden();
    $this->get('/attendance/summary/export')->assertForbidden();
});
