<?php

use App\Domain\Performance\Enums\KpiPolarity as P;
use App\Domain\Performance\Models\PerformanceReview;
use App\Domain\Performance\Services\PerformanceScorer;
use Database\Seeders\PayrollSettingSeeder;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

require_once __DIR__.'/../Attendance/helpers.php';

beforeEach(function () {
    $this->seed(PayrollSettingSeeder::class);
    $this->team = attendanceTeam();
    [$this->kasi, $this->kasiEmp] = $this->team['kasi'];
    [$this->staf, $this->stafEmp] = $this->team['staf'];
    [$this->other, $this->otherEmp] = $this->team['other'];
    [$this->hr] = $this->team['hr'];
    $this->openPeriod = function () {
        Sanctum::actingAs($this->hr);
        $id = $this->postJson('/api/v1/performance/periods', ['name' => 'Semester 1', 'start_date' => '2027-01-01', 'end_date' => '2027-06-30'])
            ->assertCreated()->assertJsonPath('data.status', 'DRAFT')->json('data.id');
        $this->postJson("/api/v1/performance/periods/{$id}/open")->assertOk()->assertJsonPath('data.status', 'OPEN')->assertJsonPath('data.reviews_count', 4);

        return $id;
    };
    $this->review = fn ($emp) => PerformanceReview::query()->where('employee_id', $emp->id)->firstOrFail();
    $this->items = fn (array $w = [60, 40]) => [
        ['name' => 'Penjualan', 'weight' => $w[0], 'target' => 100, 'unit' => 'unit', 'polarity' => 'HIGHER_BETTER'],
        ['name' => 'Keluhan', 'weight' => $w[1], 'target' => 10, 'unit' => 'kasus', 'polarity' => 'LOWER_BETTER'],
    ];
});

it('scores items and totals with integers only', function () {
    $s = new PerformanceScorer;
    expect($s->itemScore('100.00', '80', P::HIGHER_BETTER))->toBe('80.00')
        ->and($s->itemScore('100', '500', P::HIGHER_BETTER))->toBe('120.00')
        ->and($s->itemScore('10', '20', P::LOWER_BETTER))->toBe('50.00')
        ->and($s->itemScore('10', '0', P::LOWER_BETTER))->toBe('120.00')
        ->and($s->itemScore('3', '1', P::HIGHER_BETTER))->toBe('33.33')
        ->and($s->total([['score' => '80.00', 'weight' => '60.0000'], ['score' => '50.00', 'weight' => '40.0000']]))->toBe('68.00')
        ->and($s->category('90.00')->value)->toBe('ISTIMEWA')->and($s->category('89.99')->value)->toBe('BAIK')
        ->and($s->category('60')->value)->toBe('CUKUP')->and($s->category('59.99')->value)->toBe('KURANG');
});

it('runs the full cycle: open → targets → self → manager → finalize with audit log', function () {
    ($this->openPeriod)();
    $rid = ($this->review)($this->stafEmp)->public_id;

    Sanctum::actingAs($this->kasi);
    $this->putJson("/api/v1/performance/reviews/{$rid}/targets", ['items' => ($this->items)()])->assertOk()
        ->assertJsonPath('data.status', 'SELF_ASSESSMENT')->assertJsonCount(2, 'data.items');

    Sanctum::actingAs($this->staf);
    $this->postJson("/api/v1/performance/reviews/{$rid}/self-assess", ['actuals' => [90, 10]])->assertOk()
        ->assertJsonPath('data.status', 'MANAGER_ASSESSMENT')->assertJsonPath('data.self_score', '94.00');

    Sanctum::actingAs($this->kasi);
    $this->postJson("/api/v1/performance/reviews/{$rid}/manager-assess", ['actuals' => [80, 20]])->assertOk()
        ->assertJsonPath('data.status', 'CALIBRATION')->assertJsonPath('data.manager_score', '68.00');

    Sanctum::actingAs($this->staf); // pemilik belum boleh melihat skor atasan
    $this->getJson("/api/v1/performance/reviews/{$rid}")->assertOk()->assertJsonPath('data.manager_score', null);

    Sanctum::actingAs($this->hr);
    $this->postJson("/api/v1/performance/reviews/{$rid}/finalize", ['final_score' => 92.5])->assertOk()
        ->assertJsonPath('data.status', 'FINAL')->assertJsonPath('data.final_score', '92.50')->assertJsonPath('data.category', 'ISTIMEWA');
    expect(Activity::query()->where('event', 'performance.finalized')->count())->toBe(1);

    Sanctum::actingAs($this->staf);
    $this->getJson("/api/v1/performance/reviews/{$rid}")->assertJsonPath('data.category', 'ISTIMEWA');
    $this->getJson('/api/v1/performance/reviews')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/performance/employees/{$this->stafEmp->public_id}/reviews")->assertOk()->assertJsonPath('data.0.id', $rid);
});

it('rejects weights that do not sum to 100 and invalid input with 422', function () {
    ($this->openPeriod)();
    $rid = ($this->review)($this->stafEmp)->public_id;
    Sanctum::actingAs($this->kasi);

    $this->putJson("/api/v1/performance/reviews/{$rid}/targets", ['items' => ($this->items)([60, 30])])
        ->assertStatus(422)->assertJsonPath('error.code', 'KPI_WEIGHT_INVALID');
    $this->putJson("/api/v1/performance/reviews/{$rid}/targets", ['items' => []])->assertStatus(422);
    $this->putJson("/api/v1/performance/reviews/{$rid}/targets", ['items' => [['name' => 'x', 'weight' => 100, 'target' => 0, 'unit' => 'u', 'polarity' => 'X']]])
        ->assertStatus(422)->assertJsonValidationErrors(['items.0.target', 'items.0.polarity'], 'error.details');
    expect(($this->review)($this->stafEmp)->status->value)->toBe('TARGET_SETTING');
});

it('returns 409 on wrong state and 422 on actuals count mismatch', function () {
    ($this->openPeriod)();
    $rid = ($this->review)($this->stafEmp)->public_id;

    Sanctum::actingAs($this->staf);
    $this->postJson("/api/v1/performance/reviews/{$rid}/self-assess", ['actuals' => [1]])->assertStatus(409)->assertJsonPath('error.code', 'PERFORMANCE_REVIEW_STATE');
    Sanctum::actingAs($this->kasi);
    $this->putJson("/api/v1/performance/reviews/{$rid}/targets", ['items' => ($this->items)()])->assertOk();
    $this->putJson("/api/v1/performance/reviews/{$rid}/targets", ['items' => ($this->items)()])->assertStatus(409);
    Sanctum::actingAs($this->staf);
    $this->postJson("/api/v1/performance/reviews/{$rid}/self-assess", ['actuals' => [1]])->assertStatus(422)->assertJsonPath('error.code', 'KPI_ACTUAL_COUNT');
    Sanctum::actingAs($this->hr);
    $this->postJson("/api/v1/performance/reviews/{$rid}/finalize", [])->assertStatus(409);
});

it('enforces ownership and scope (IDOR)', function () {
    ($this->openPeriod)();
    $rid = ($this->review)($this->stafEmp)->public_id;

    Sanctum::actingAs($this->other); // luar subtree → 404
    $this->getJson("/api/v1/performance/reviews/{$rid}")->assertNotFound();
    $this->postJson("/api/v1/performance/reviews/{$rid}/self-assess", ['actuals' => [1]])->assertNotFound();
    $this->getJson("/api/v1/performance/employees/{$this->stafEmp->public_id}/reviews")->assertNotFound();
    $this->getJson('/api/v1/performance/reviews/not-a-uuid')->assertNotFound();

    Sanctum::actingAs($this->staf); // pemilik tidak boleh menetapkan target / menilai / finalisasi
    $this->putJson("/api/v1/performance/reviews/{$rid}/targets", ['items' => ($this->items)()])->assertForbidden();
    $this->postJson("/api/v1/performance/reviews/{$rid}/manager-assess", ['actuals' => [1]])->assertForbidden();
    $this->postJson("/api/v1/performance/reviews/{$rid}/finalize", [])->assertForbidden();
    $this->getJson('/api/v1/performance/periods')->assertForbidden();
    $this->getJson('/api/v1/performance/reviews?scope=team')->assertForbidden();

    Sanctum::actingAs($this->kasi); // atasan bukan penilai diri sendiri; tidak bisa self-assess bawahan
    $this->postJson("/api/v1/performance/reviews/{$rid}/self-assess", ['actuals' => [1]])->assertForbidden();
    $this->getJson('/api/v1/performance/reviews?scope=team')->assertOk()->assertJsonPath('data.0.id', $rid);
    $this->getJson("/api/v1/performance/employees/{$this->otherEmp->public_id}/reviews")->assertNotFound();
});

it('manages periods: update/delete only in DRAFT, close, and rejects bad dates', function () {
    Sanctum::actingAs($this->hr);
    $this->postJson('/api/v1/performance/periods', ['name' => 'X', 'start_date' => '2027-02-01', 'end_date' => '2027-01-01'])->assertStatus(422);
    $id = $this->postJson('/api/v1/performance/periods', ['name' => 'X', 'start_date' => '2027-01-01', 'end_date' => '2027-01-31'])->json('data.id');
    $this->putJson("/api/v1/performance/periods/{$id}", ['name' => 'Y', 'start_date' => '2027-01-01', 'end_date' => '2027-02-28'])->assertOk()->assertJsonPath('data.name', 'Y');
    $this->postJson("/api/v1/performance/periods/{$id}/close")->assertStatus(409);
    $this->postJson("/api/v1/performance/periods/{$id}/open")->assertOk();
    $this->postJson("/api/v1/performance/periods/{$id}/open")->assertStatus(409);
    $this->deleteJson("/api/v1/performance/periods/{$id}")->assertStatus(409);
    $this->postJson("/api/v1/performance/periods/{$id}/close")->assertOk()->assertJsonPath('data.status', 'CLOSED');
    $rid = PerformanceReview::query()->first()->public_id;
    $this->postJson("/api/v1/performance/reviews/{$rid}/finalize", [])->assertStatus(409); // periode tertutup
    $this->postJson('/api/v1/performance/reviews', ['period_id' => $id, 'employee_id' => $this->stafEmp->public_id])->assertStatus(409);
});

it('serves web pages with the right access', function () {
    ($this->openPeriod)();
    $rid = ($this->review)($this->stafEmp)->public_id;

    $this->actingAs($this->staf)->get('/performance/reviews')->assertOk()->assertSee('Semester 1');
    $this->actingAs($this->staf)->get("/performance/reviews/{$rid}")->assertOk();
    $this->actingAs($this->staf)->get('/performance/team')->assertForbidden();
    $this->actingAs($this->staf)->get('/performance/periods')->assertForbidden();
    $this->actingAs($this->other)->get("/performance/reviews/{$rid}")->assertNotFound();
    $this->actingAs($this->kasi)->get('/performance/team')->assertOk()->assertSee($this->stafEmp->full_name);
    $this->actingAs($this->kasi)->get("/performance/reviews/{$rid}")->assertOk()->assertSee('Tetapkan KPI');
    $this->actingAs($this->kasi)->get("/performance/employees/{$this->stafEmp->public_id}/reviews")->assertOk();
    $this->actingAs($this->hr)->get('/performance/periods')->assertOk()->assertSee('Semester 1');

    $this->actingAs($this->kasi)->put("/performance/reviews/{$rid}/targets", ['items' => [['name' => 'A', 'weight' => 100, 'target' => 5, 'unit' => 'x', 'polarity' => 'HIGHER_BETTER'], ['name' => '']]])
        ->assertRedirect(route('performance.reviews.show', $rid));
    expect(($this->review)($this->stafEmp)->status->value)->toBe('SELF_ASSESSMENT');
    $this->actingAs($this->staf)->post("/performance/reviews/{$rid}/self-assess", ['actuals' => [5]])->assertRedirect();
    $this->actingAs($this->hr)->post('/performance/periods', ['name' => 'B', 'start_date' => '2027-07-01', 'end_date' => '2027-12-31'])->assertRedirect();
});
