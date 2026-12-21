<?php

use App\Domain\Approval\Enums\ApprovalActionType as Act;
use App\Domain\Approval\Enums\ApprovalStatus;
use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Models\WorkLocation;
use App\Domain\Attendance\Models\WorkSchedule;
use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Organization\Models\Position;
use Carbon\CarbonImmutable;
use Database\Seeders\ApprovalFlowSeeder;
use Database\Seeders\PayrollSettingSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

/** File sungguhan di disk: tipe dibaca dari ISI (UploadedFile::fake() menebak dari nama sehingga tidak menguji apa-apa). */
function upload(string $name, string $content): UploadedFile
{
    file_put_contents($path = tempnam(sys_get_temp_dir(), 'bt'), $content);

    return new UploadedFile($path, $name, null, null, true);
}

beforeEach(function () {
    $this->seed([ApprovalFlowSeeder::class, PayrollSettingSeeder::class]);
    CarbonImmutable::setTestNow('2026-12-21 02:00:00'); // Senin 09:00 WIB
    Storage::fake(config('hcms.attendance.photo_disk'));

    $positions = [];
    $parent = null;
    foreach ([0, 1, 2, 4] as $level) {
        $pos = Position::factory()->structural($level);
        $positions[$level] = ($parent ? $pos->reportsTo($parent) : $pos)->create();
        $parent = $positions[$level];
    }
    $staf = Position::factory()->reportsTo($positions[4])->create();
    $schedule = WorkSchedule::factory()->create(['start_time' => '07:30', 'end_time' => '16:30', 'work_days' => [1, 2, 3, 4, 5]]);
    $location = WorkLocation::factory()->create(['timezone' => 'Asia/Jakarta']);
    $this->make = function (Position $pos, string ...$roles) use ($schedule, $location) {
        $user = userWithRole(...$roles);
        $emp = Employee::factory()->withUser($user)->create(['work_schedule_id' => $schedule->id, 'work_location_id' => $location->id]);
        EmployeeAssignment::factory()->create(['employee_id' => $emp->id, 'position_id' => $pos->id]);

        return [$user, $emp];
    };
    [$this->bod] = ($this->make)($positions[0], 'bod');
    [$this->bod1] = ($this->make)($positions[1], 'bod');
    [$this->bod2] = ($this->make)($positions[2], 'bod');
    [$this->kasi, $this->kasiEmp] = ($this->make)($positions[4], 'manager');
    [$this->user, $this->employee] = ($this->make)($staf);
    [$this->rekan, $this->rekanEmp] = ($this->make)($staf);
    [$this->orang] = ($this->make)(Position::factory()->create()); // di luar hierarki
    $this->finance = userWithRole('finance');
    $this->approvals = app(ApprovalService::class);

    $this->payload = fn (array $over = []) => $over + [
        'destination' => 'Surabaya', 'is_overseas' => false, 'purpose' => 'Audit cabang',
        'depart_date' => '2026-12-22', 'return_date' => '2026-12-24', // 3 hari kalender
        'participants' => [], 'costs' => ['TRANSPORT' => 1_000_000, 'ACCOMMODATION' => 500_000, 'OTHER' => 100_000], 'advance_amount' => 0,
    ];
    $this->create = function (array $over = [], $as = null) {
        Sanctum::actingAs($as ?? $this->user);

        return $this->postJson('/api/v1/business-trips', ($this->payload)($over));
    };
    $this->submitted = function (array $over = []) {
        $id = ($this->create)($over)->assertCreated()->json('data.id');
        $this->postJson("/api/v1/business-trips/{$id}/submit")->assertOk();

        return BusinessTrip::query()->where('public_id', $id)->firstOrFail();
    };
    $this->approveAs = fn (BusinessTrip $trip, $user) => $this->approvals->act($trip->approvalRequest()->first(), $user, Act::APPROVE);
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('computes per diem from zone rate × level × calendar days', function () {
    // staf domestik 400rb + kasi (BOD-4) 500rb = 900rb × 3 hari = 2,7 jt; + 1,6 jt biaya lain
    $res = ($this->create)(['participants' => [$this->kasiEmp->public_id]])->assertCreated();

    $res->assertJsonPath('data.total_budget', 4_300_000)->assertJsonPath('data.days', 3)->assertJsonPath('data.status', 'DRAFT');
    expect(collect($res->json('data.costs'))->firstWhere('category', 'PER_DIEM')['planned_amount'])->toBe(2_700_000)
        ->and(collect($res->json('data.participants'))->pluck('id')->all())->toContain($this->employee->public_id, $this->kasiEmp->public_id);
});

it('uses the overseas rate when is_overseas', function () {
    $res = ($this->create)(['is_overseas' => true, 'costs' => []])->assertCreated();

    $res->assertJsonPath('data.total_budget', 3_000_000); // 1 jt × 3 hari
});

it('validates participants, advance and dates', function (array $over, int $status) {
    ($this->create)($over)->assertStatus($status);
})->with([
    'duplicate participant' => [fn () => ['participants' => [Employee::factory()->create()->public_id, Employee::query()->latest('id')->first()->public_id]], 422],
    'unknown participant' => [['participants' => ['6f3b0f5e-0000-4000-8000-000000000000']], 422],
    'advance above budget' => [['advance_amount' => 99_000_000], 422],
    'return before depart' => [['return_date' => '2026-12-20'], 422],
    'negative cost' => [['costs' => ['TRANSPORT' => -1]], 422],
]);

it('rejects more than 20 participants and inactive employees', function () {
    $many = Employee::factory()->count(20)->create()->pluck('public_id')->all();
    ($this->create)(['participants' => $many])->assertStatus(422);

    $inactive = Employee::factory()->create(['status' => 'INACTIVE']);
    ($this->create)(['participants' => [$inactive->public_id]])->assertStatus(422)->assertJsonPath('error.code', 'BUSINESS_TRIP_PARTICIPANTS');
});

it('rejects overlap with leave or another trip of any participant with 409', function () {
    LeaveRequest::factory()->create(['employee_id' => $this->rekanEmp->id, 'start_date' => '2026-12-23', 'end_date' => '2026-12-23', 'status' => 'PENDING']);
    ($this->create)(['participants' => [$this->rekanEmp->public_id]])->assertStatus(409)->assertJsonPath('error.code', 'BUSINESS_TRIP_OVERLAP_LEAVE');

    ($this->submitted)(['participants' => [$this->kasiEmp->public_id]]);
    ($this->create)(['depart_date' => '2026-12-24', 'return_date' => '2026-12-26'], $this->kasi)
        ->assertStatus(409)->assertJsonPath('error.code', 'BUSINESS_TRIP_OVERLAP_TRIP');
    ($this->create)(['depart_date' => '2026-12-25', 'return_date' => '2026-12-26'], $this->kasi)->assertCreated(); // tidak bertabrakan
});

it('≤ 10 jt: atasan → finance, then marks every participant DINAS on each day', function () {
    $trip = ($this->submitted)(['participants' => [$this->rekanEmp->public_id]]);
    expect($trip->status->value)->toBe('PENDING')->and($trip->approvalRequest->current_approver_id)->toBe($this->kasi->id);

    ($this->approveAs)($trip, $this->kasi);
    expect($trip->approvalRequest()->first()->current_role)->toBe('finance');
    expect(($this->approveAs)($trip, $this->finance)->status)->toBe(ApprovalStatus::APPROVED);

    expect($trip->fresh()->status->value)->toBe('APPROVED');
    foreach ([$this->employee, $this->rekanEmp] as $emp) {
        foreach (['2026-12-22', '2026-12-23', '2026-12-24'] as $day) {
            expect(Attendance::query()->where('employee_id', $emp->id)->where('date', $day)->value('status')?->value)->toBe('DINAS');
        }
    }
});

it('30 jt: atasan → BOD-2 → finance', function () {
    $trip = ($this->submitted)(['costs' => ['TRANSPORT' => 28_800_000]]); // 1,2 jt per diem + 28,8 jt = 30 jt
    expect($trip->total_budget)->toBe(30_000_000);

    ($this->approveAs)($trip, $this->kasi);
    expect($trip->approvalRequest()->first()->current_approver_id)->toBe($this->bod2->id);
    ($this->approveAs)($trip, $this->bod2);
    expect($trip->approvalRequest()->first()->current_role)->toBe('finance');
    expect(($this->approveAs)($trip, $this->finance)->status)->toBe(ApprovalStatus::APPROVED);
});

it('60 jt luar negeri: atasan → BOD-2 → BOD-1 → BOD → finance', function () {
    $trip = ($this->submitted)(['is_overseas' => true, 'costs' => ['TRANSPORT' => 57_000_000]]); // 3 jt + 57 jt
    expect($trip->total_budget)->toBe(60_000_000);

    foreach ([$this->kasi, $this->bod2, $this->bod1, $this->bod] as $approver) {
        expect($trip->approvalRequest()->first()->current_approver_id)->toBe($approver->id);
        ($this->approveAs)($trip, $approver);
    }
    expect($trip->approvalRequest()->first()->current_role)->toBe('finance');
    expect(($this->approveAs)($trip, $this->finance)->status)->toBe(ApprovalStatus::APPROVED);
});

it('skips BOD-1 for 30 jt overseas but still needs BOD', function () {
    $trip = ($this->submitted)(['is_overseas' => true, 'costs' => ['TRANSPORT' => 27_000_000]]); // 30 jt
    ($this->approveAs)($trip, $this->kasi);
    ($this->approveAs)($trip, $this->bod2);

    expect($trip->approvalRequest()->first()->current_approver_id)->toBe($this->bod->id);
});

it('lets the requester edit and resubmit after RETURNED, with a recomputed budget', function () {
    $trip = ($this->submitted)();
    $this->approvals->act($trip->approvalRequest()->first(), $this->kasi, Act::RETURN, 'Kurangi biaya');
    expect($trip->fresh()->status->value)->toBe('RETURNED');

    Sanctum::actingAs($this->user);
    $this->patchJson("/api/v1/business-trips/{$trip->public_id}", ($this->payload)(['costs' => ['TRANSPORT' => 0]]))
        ->assertOk()->assertJsonPath('data.total_budget', 1_200_000);
    $this->postJson("/api/v1/business-trips/{$trip->public_id}/submit")->assertOk()->assertJsonPath('data.status', 'PENDING');
});

it('refuses to edit or submit a trip that is no longer a draft (409)', function () {
    $trip = ($this->submitted)();

    $this->patchJson("/api/v1/business-trips/{$trip->public_id}", ($this->payload)())->assertStatus(409);
    $this->postJson("/api/v1/business-trips/{$trip->public_id}/submit")->assertStatus(409);
});

it('refuses submission with a past depart date', function () {
    $id = ($this->create)(['depart_date' => '2026-12-20', 'return_date' => '2026-12-21'])->assertCreated()->json('data.id');

    $this->postJson("/api/v1/business-trips/{$id}/submit")->assertStatus(422)->assertJsonPath('error.code', 'BUSINESS_TRIP_DATE_PAST');
});

it('cancelling an approved trip goes through approval and frees the DINAS days', function () {
    $trip = ($this->submitted)();
    ($this->approveAs)($trip, $this->kasi);
    ($this->approveAs)($trip, $this->finance);
    expect(Attendance::query()->where('employee_id', $this->employee->id)->where('date', '2026-12-22')->value('status')?->value)->toBe('DINAS');

    Sanctum::actingAs($this->user);
    $this->postJson("/api/v1/business-trips/{$trip->public_id}/cancel", ['note' => 'Batal'])->assertOk()->assertJsonPath('data.status', 'CANCEL_PENDING');
    ($this->approveAs)($trip, $this->kasi);
    ($this->approveAs)($trip, $this->finance);

    expect($trip->fresh()->status->value)->toBe('CANCELLED')
        ->and(Attendance::query()->where('employee_id', $this->employee->id)->where('date', '2026-12-22')->value('status')?->value)->not->toBe('DINAS');
});

it('cancels a draft directly', function () {
    $id = ($this->create)()->json('data.id');

    $this->postJson("/api/v1/business-trips/{$id}/cancel")->assertOk()->assertJsonPath('data.status', 'CANCELLED');
});

describe('realization', function () {
    beforeEach(function () {
        $this->approved = function (int $advance, array $over = []) {
            $trip = ($this->submitted)(['advance_amount' => $advance] + $over); // budget 2,8 jt
            ($this->approveAs)($trip, $this->kasi);
            ($this->approveAs)($trip, $this->finance);

            return $trip->refresh();
        };
        $this->realize = fn (BusinessTrip $trip, array $amounts, array $files = []) => $this->post("/api/v1/business-trips/{$trip->public_id}/realization", [
            'costs' => collect($amounts)->map(fn ($a, $cat) => ['actual_amount' => $a] + (isset($files[$cat]) ? ['receipt' => $files[$cat]] : []))->all(),
        ], ['Accept' => 'application/json']);
        $this->all = fn (int $perDiem, int $transport, int $hotel, int $other) => ['PER_DIEM' => $perDiem, 'TRANSPORT' => $transport, 'ACCOMMODATION' => $hotel, 'OTHER' => $other];
    });

    it('settles a positive difference (company pays) after the return date', function () {
        $trip = ($this->approved)(1_000_000);
        CarbonImmutable::setTestNow('2026-12-25 03:00:00');
        Sanctum::actingAs($this->user);

        ($this->realize)($trip, ($this->all)(1_200_000, 1_500_000, 600_000, 200_000), ['TRANSPORT' => upload('tiket.png', base64_decode(PNG))])
            ->assertOk()->assertJsonPath('data.status', 'COMPLETED')->assertJsonPath('data.realized_amount', 3_500_000)->assertJsonPath('data.settlement', 2_500_000);

        expect($trip->fresh()->status->value)->toBe('COMPLETED')
            ->and(Attendance::query()->where('employee_id', $this->employee->id)->where('date', '2026-12-23')->value('status')?->value)->toBe('DINAS');
    });

    it('settles a negative difference (employee returns advance)', function () {
        $trip = ($this->approved)(2_800_000);
        CarbonImmutable::setTestNow('2026-12-25 03:00:00');
        Sanctum::actingAs($this->user);

        ($this->realize)($trip, ($this->all)(1_200_000, 0, 500_000, 0))->assertOk()
            ->assertJsonPath('data.realized_amount', 1_700_000)->assertJsonPath('data.settlement', -1_100_000);
    });

    it('rejects realization before the return date, twice, or by someone else', function () {
        $trip = ($this->approved)(0);
        Sanctum::actingAs($this->user);
        ($this->realize)($trip, ($this->all)(1, 1, 1, 1))->assertStatus(422)->assertJsonPath('error.code', 'BUSINESS_TRIP_NOT_FINISHED');

        CarbonImmutable::setTestNow('2026-12-25 03:00:00');
        ($this->realize)($trip, ($this->all)(1, 1, 1, 1))->assertOk();
        ($this->realize)($trip, ($this->all)(1, 1, 1, 1))->assertStatus(409);
        $this->postJson("/api/v1/business-trips/{$trip->public_id}/cancel")->assertStatus(409); // COMPLETED tak bisa dibatalkan

        Sanctum::actingAs($this->kasi);
        ($this->realize)($trip, ($this->all)(1, 1, 1, 1))->assertForbidden();
    });

    it('rejects a php file renamed to .jpg and keeps nothing stored', function () {
        $trip = ($this->approved)(0);
        CarbonImmutable::setTestNow('2026-12-25 03:00:00');
        Sanctum::actingAs($this->user);

        ($this->realize)($trip, ($this->all)(1, 1, 1, 1), ['TRANSPORT' => upload('bukti.jpg', '<?php system($_GET["c"]);')])
            ->assertStatus(422)->assertJsonValidationErrors(['costs.TRANSPORT.receipt'], 'error.details');

        expect($trip->fresh()->status->value)->toBe('APPROVED')->and(Storage::disk(config('hcms.attendance.photo_disk'))->allFiles())->toBe([]);
    });

    it('serves receipts only to those who can view the trip', function () {
        $trip = ($this->approved)(0);
        CarbonImmutable::setTestNow('2026-12-25 03:00:00');
        Sanctum::actingAs($this->user);
        ($this->realize)($trip, ($this->all)(1, 1, 1, 1), ['TRANSPORT' => upload('tiket.png', base64_decode(PNG))])->assertOk();

        $this->get("/business-trips/{$trip->public_id}/receipts/TRANSPORT")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get("/business-trips/{$trip->public_id}/receipts/OTHER")->assertNotFound();
        $this->actingAs($this->orang)->get("/business-trips/{$trip->public_id}/receipts/TRANSPORT")->assertNotFound();
    });
});

describe('access', function () {
    it('hides trips outside scope (IDOR) with 404 and refuses non-requesters with 403', function () {
        $trip = ($this->submitted)();
        $draft = ($this->create)()->json('data.id'); // tumpang tindih → pakai tanggal lain
        $other = ($this->create)(['depart_date' => '2027-01-10', 'return_date' => '2027-01-11'])->assertCreated()->json('data.id');

        Sanctum::actingAs($this->orang);
        $this->getJson("/api/v1/business-trips/{$trip->public_id}")->assertNotFound();
        $this->patchJson("/api/v1/business-trips/{$trip->public_id}", ($this->payload)())->assertNotFound();
        $this->postJson("/api/v1/business-trips/{$trip->public_id}/submit")->assertNotFound();
        $this->postJson("/api/v1/business-trips/{$trip->public_id}/cancel")->assertNotFound();
        $this->get("/business-trips/{$trip->public_id}")->assertNotFound();

        Sanctum::actingAs($this->kasi); // atasan melihat dinas yang diajukan, tetapi bukan draf & tak boleh mengubah
        $this->getJson("/api/v1/business-trips/{$trip->public_id}")->assertOk();
        $this->getJson("/api/v1/business-trips/{$other}")->assertNotFound();
        $this->patchJson("/api/v1/business-trips/{$trip->public_id}", ($this->payload)())->assertForbidden();
        $this->postJson("/api/v1/business-trips/{$trip->public_id}/submit")->assertForbidden();
    });

    it('lists own trips and team trips only through visibleTo', function () {
        ($this->submitted)(['participants' => [$this->rekanEmp->public_id]]);
        ($this->create)(['depart_date' => '2027-02-01', 'return_date' => '2027-02-02']); // draf

        $this->getJson('/api/v1/business-trips')->assertOk()->assertJsonCount(2, 'data');
        Sanctum::actingAs($this->rekan);
        $this->getJson('/api/v1/business-trips')->assertOk()->assertJsonCount(1, 'data'); // peserta: tanpa draf
        Sanctum::actingAs($this->kasi);
        $this->getJson('/api/v1/business-trips?scope=team')->assertOk()->assertJsonCount(1, 'data');
        Sanctum::actingAs($this->orang);
        $this->getJson('/api/v1/business-trips?scope=team')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/business-trips?scope=all')->assertStatus(422);
    });

    it('requires authentication', function () {
        $this->getJson('/api/v1/business-trips')->assertUnauthorized();
    });

    it('renders the web pages for the owner', function () {
        $trip = ($this->create)()->json('data.id');

        $this->actingAs($this->user);
        foreach (['/business-trips', '/business-trips/create', "/business-trips/{$trip}", "/business-trips/{$trip}/edit"] as $url) {
            $this->get($url)->assertOk();
        }
        $this->post("/business-trips/{$trip}/submit")->assertRedirect("/business-trips/{$trip}");
        expect(BusinessTrip::query()->where('public_id', $trip)->value('status')->value)->toBe('PENDING');
        $this->get("/business-trips/{$trip}/realization")->assertOk();
    });

    it('creates and updates drafts from the web form', function () {
        $this->actingAs($this->user);
        $this->post('/business-trips', ($this->payload)(['participants' => [$this->rekanEmp->public_id]]))->assertRedirect();
        $trip = BusinessTrip::query()->sole();
        $this->patch("/business-trips/{$trip->public_id}", ($this->payload)(['destination' => 'Medan']))->assertRedirect("/business-trips/{$trip->public_id}");

        expect($trip->fresh()->destination)->toBe('Medan');
        $this->post('/business-trips', ($this->payload)(['purpose' => '']))->assertSessionHasErrors('purpose');
    });
});

describe('report', function () {
    it('is restricted by permission and scoped by visibleTo (finance sees all)', function () {
        ($this->submitted)();

        $this->actingAs($this->user)->get('/business-trips/report')->assertForbidden();
        $this->actingAs($this->kasi)->get('/business-trips/report?from=2026-12-01&to=2026-12-31')->assertOk()->assertSee('Surabaya');
        $this->actingAs(userWithRole('manager'))->get('/business-trips/report?from=2026-12-01&to=2026-12-31')->assertOk()->assertDontSee('Surabaya');
        $this->actingAs($this->finance)->get('/business-trips/report?from=2026-12-01&to=2026-12-31')->assertOk()->assertSee('Surabaya');
        $this->actingAs($this->finance)->get('/business-trips/report?from=2027-01-01&to=2027-01-31')->assertOk()->assertDontSee('Surabaya');
    });

    it('exports CSV with neutralized formulas and no drafts', function () {
        ($this->submitted)(['destination' => '=cmd|calc']);
        ($this->create)(['destination' => 'Rahasia Draf', 'depart_date' => '2027-01-05', 'return_date' => '2027-01-06']);

        $csv = $this->actingAs($this->finance)->get('/business-trips/report/export?from=2026-12-01&to=2027-01-31')->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->streamedContent();

        expect($csv)->toContain("'=cmd|calc")->not->toContain('Rahasia Draf')->toContain('2800000');
    });
});

it('rejects participants outside the requester scope', function () {
    $stranger = Employee::factory()->create();
    ($this->create)(['participants' => [$stranger->public_id]])->assertStatus(422)->assertJsonPath('error.code', 'BUSINESS_TRIP_PARTICIPANTS');
});
