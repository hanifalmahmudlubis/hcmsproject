<?php

use App\Domain\Attendance\Models\Holiday;
use App\Domain\Attendance\Models\WorkLocation;
use App\Domain\Attendance\Models\WorkSchedule;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->hr = userWithRole('hr_admin');
});

it('creates, edits and updates work locations via the web', function () {
    $this->actingAs($this->hr)->get('/work-locations')->assertOk();
    $this->post('/work-locations', ['name' => 'Kantor Pusat', 'latitude' => -6.9175, 'longitude' => 107.6191, 'radius_m' => 150,
        'timezone' => 'Asia/Jakarta', 'is_active' => '1'])->assertRedirect(route('work-locations.index'))->assertSessionHasNoErrors();
    $loc = WorkLocation::query()->sole();

    $this->get(route('work-locations.edit', $loc))->assertOk()->assertSee('Kantor Pusat');
    $this->patch(route('work-locations.update', $loc), ['name' => 'Kantor Pusat', 'latitude' => -6.9, 'longitude' => 107.6, 'radius_m' => 200,
        'timezone' => 'Asia/Makassar', 'is_active' => '0'])->assertRedirect();
    expect($loc->fresh())->radius_m->toBe(200)->timezone->toBe('Asia/Makassar')->is_active->toBeFalse();
});

it('validates work location input', function () {
    $this->actingAs($this->hr)->post('/work-locations', ['name' => '', 'latitude' => 91, 'longitude' => 181, 'radius_m' => 0, 'timezone' => 'Mars/Olympus'])
        ->assertSessionHasErrors(['name', 'latitude', 'longitude', 'radius_m', 'timezone']);
});

it('creates and updates work schedules incl. a night shift', function () {
    $this->actingAs($this->hr)->get('/work-schedules')->assertOk();
    $this->post('/work-schedules', ['name' => 'Shift Malam', 'work_days' => ['5', '1', '3'], 'start_time' => '22:00', 'end_time' => '06:00', 'late_tolerance_min' => 5])
        ->assertSessionHasNoErrors();
    $s = WorkSchedule::query()->sole();
    expect($s->work_days)->toBe([1, 3, 5]);

    $this->get(route('work-schedules.edit', $s))->assertOk()->assertSee(__('Shift malam'));
    $this->patch(route('work-schedules.update', $s), ['name' => 'Shift Malam', 'work_days' => [1, 2], 'start_time' => '21:00', 'end_time' => '05:00', 'late_tolerance_min' => 0])
        ->assertSessionHasNoErrors();
    expect($s->fresh()->work_days)->toBe([1, 2]);
});

it('validates work schedule input', function () {
    $this->actingAs($this->hr)->post('/work-schedules', ['name' => 'X', 'work_days' => [0, 8], 'start_time' => '25:00', 'end_time' => 'x', 'late_tolerance_min' => -1])
        ->assertSessionHasErrors(['work_days.0', 'work_days.1', 'start_time', 'end_time', 'late_tolerance_min']);
    $this->post('/work-schedules', ['name' => 'X', 'work_days' => [], 'start_time' => '08:00', 'end_time' => '08:00', 'late_tolerance_min' => 0])
        ->assertSessionHasErrors(['work_days', 'end_time']);
});

it('creates, updates and deletes holidays; date is unique', function () {
    $this->actingAs($this->hr)->post('/holidays', ['date' => '2027-01-01', 'name' => 'Tahun Baru', 'type' => 'NATIONAL'])->assertSessionHasNoErrors();
    $h = Holiday::query()->sole();
    $this->get('/holidays?year=2027')->assertOk()->assertSee('Tahun Baru');
    $this->get(route('holidays.edit', $h))->assertOk();

    $this->post('/holidays', ['date' => '2027-01-01', 'name' => 'Dobel', 'type' => 'COMPANY'])->assertSessionHasErrors('date');
    $this->post('/holidays', ['date' => '2027-01-02', 'name' => 'X', 'type' => 'BOGUS'])->assertSessionHasErrors('type');
    $this->patch(route('holidays.update', $h), ['date' => '2027-01-01', 'name' => 'Tahun Baru 2027', 'type' => 'NATIONAL'])->assertSessionHasNoErrors();
    expect($h->fresh()->name)->toBe('Tahun Baru 2027');

    $this->delete(route('holidays.destroy', $h))->assertRedirect();
    expect(Holiday::query()->count())->toBe(0);
});

it('forbids master pages and writes for non-HR', function (string $method, string $url) {
    $loc = WorkLocation::factory()->create();
    $this->actingAs(userWithRole('manager'))->call($method, str_replace('{id}', (string) $loc->id, $url))->assertForbidden();
})->with([
    ['GET', '/work-locations'], ['POST', '/work-locations'], ['PATCH', '/work-locations/{id}'],
    ['GET', '/work-schedules'], ['POST', '/work-schedules'], ['GET', '/holidays'], ['POST', '/holidays'],
]);

it('serves master data over the API', function () {
    Sanctum::actingAs($this->hr);
    $loc = $this->postJson('/api/v1/work-locations', ['name' => 'Site B', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_m' => 100, 'timezone' => 'Asia/Jakarta'])
        ->assertCreated()->assertJsonPath('data.is_active', true)->json('data.id');
    $this->patchJson("/api/v1/work-locations/$loc", ['radius_m' => 300])->assertOk()->assertJsonPath('data.radius_m', 300)->assertJsonPath('data.name', 'Site B');
    $this->getJson('/api/v1/work-locations')->assertOk()->assertJsonCount(1, 'data');
    $this->postJson('/api/v1/work-locations', ['name' => 'x', 'latitude' => 0, 'longitude' => 0, 'radius_m' => 100, 'timezone' => 'WIB'])->assertStatus(422);

    $sch = $this->postJson('/api/v1/work-schedules', ['name' => 'Reguler', 'work_days' => [1, 2, 3, 4, 5], 'start_time' => '08:00', 'end_time' => '17:00', 'late_tolerance_min' => 10])
        ->assertCreated()->assertJsonPath('data.is_night_shift', false)->json('data.id');
    $this->patchJson("/api/v1/work-schedules/$sch", ['late_tolerance_min' => 15])->assertOk()->assertJsonPath('data.late_tolerance_min', 15);
    $this->getJson('/api/v1/work-schedules')->assertOk()->assertJsonPath('data.0.start_time', '08:00');

    $this->postJson('/api/v1/holidays', ['date' => '2027-03-01', 'name' => 'Libur', 'type' => 'COMPANY'])->assertCreated();
    $this->postJson('/api/v1/holidays', ['date' => '2027-03-01', 'name' => 'Libur', 'type' => 'COMPANY'])->assertStatus(422);
});

it('lets every employee read holidays but only HR write masters via API', function () {
    Holiday::factory()->create(['date' => '2027-05-01']);
    Sanctum::actingAs(userWithRole());

    $this->getJson('/api/v1/holidays?year=2027')->assertOk()->assertJsonCount(1, 'data');
    $this->postJson('/api/v1/holidays', ['date' => '2027-06-01', 'name' => 'x', 'type' => 'COMPANY'])->assertForbidden();
    $this->getJson('/api/v1/work-locations')->assertForbidden();
    $this->patchJson('/api/v1/work-schedules/'.WorkSchedule::factory()->create()->id, [])->assertForbidden();
});
