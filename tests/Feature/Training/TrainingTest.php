<?php

use App\Domain\Approval\Enums\ApprovalActionType as Act;
use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Document\Models\Document;
use App\Domain\Employee\Models\Employee;
use App\Domain\Training\Models\Certification;
use App\Domain\Training\Models\Training;
use App\Domain\Training\Models\TrainingParticipant;
use Database\Seeders\ApprovalFlowSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/../Attendance/helpers.php';

beforeEach(function () {
    Storage::fake('local');
    $this->seed(ApprovalFlowSeeder::class); // TRAINING: atasan langsung → hr_training
    $this->team = attendanceTeam();
    $this->hrTraining = userWithRole('hr_training');
    $this->training = Training::factory()->create(['quota' => 1]);
    $this->register = function ($user, ?Training $t = null) {
        Sanctum::actingAs($user);

        return $this->postJson('/api/v1/trainings/'.($t ?? $this->training)->public_id.'/register');
    };
    $this->approve = function (Employee $employee, Training $t) {
        $p = TrainingParticipant::query()->where('employee_id', $employee->id)->where('training_id', $t->id)->firstOrFail();
        $svc = app(ApprovalService::class);
        $svc->act($p->approvalRequest->refresh(), $this->team['kasi'][0], Act::APPROVE);
        $svc->act($p->approvalRequest->refresh(), $this->hrTraining, Act::APPROVE);

        return $p->refresh();
    };
});

it('lets hr_training manage the catalog and any employee browse it', function () {
    $body = ['title' => 'K3 Dasar', 'type' => 'EXTERNAL', 'provider' => 'LSP', 'start_date' => '2027-02-01', 'end_date' => '2027-02-02', 'quota' => 10, 'cost' => 1500000];

    Sanctum::actingAs($this->team['staf'][0]);
    $this->postJson('/api/v1/trainings', $body)->assertForbidden();
    $this->patchJson("/api/v1/trainings/{$this->training->public_id}", ['title' => 'x'])->assertForbidden();
    $this->getJson('/api/v1/trainings')->assertOk()->assertJsonPath('data.0.id', $this->training->public_id);
    $this->getJson("/api/v1/trainings/{$this->training->public_id}")->assertOk()->assertJsonPath('data.seats_taken', 0);

    Sanctum::actingAs($this->hrTraining);
    $this->postJson('/api/v1/trainings', [])->assertStatus(422)->assertJsonValidationErrors(['title', 'type', 'start_date', 'end_date'], 'error.details');
    $this->postJson('/api/v1/trainings', [...$body, 'end_date' => '2027-01-01', 'cost' => -1])->assertStatus(422)->assertJsonValidationErrors(['end_date', 'cost'], 'error.details');
    $id = $this->postJson('/api/v1/trainings', $body)->assertCreated()->assertJsonPath('data.cost', 1500000)->json('data.id');
    $this->patchJson("/api/v1/trainings/$id", ['quota' => 12])->assertOk()->assertJsonPath('data.quota', 12);
});

it('registers an employee, routes approval to the supervisor then HR, and honours the quota (409 when full)', function () {
    [$stafUser, $staf] = $this->team['staf'];
    ($this->register)($stafUser)->assertCreated()->assertJsonPath('data.status', 'PENDING')
        ->assertJsonPath('data.approval.current_approver', $this->team['kasi'][0]->name);
    ($this->register)($stafUser)->assertStatus(409)->assertJsonPath('error.code', 'ALREADY_REGISTERED');
    ($this->register)($this->team['other'][0])->assertStatus(409)->assertJsonPath('error.code', 'TRAINING_FULL'); // kuota 1

    expect(($this->approve)($staf, $this->training)->status->value)->toBe('APPROVED');
    Sanctum::actingAs($stafUser);
    $this->getJson("/api/v1/trainings/{$this->training->public_id}")->assertJsonPath('data.seats_taken', 1);
});

it('frees the seat when a registration is rejected or cancelled', function () {
    [$stafUser, $staf] = $this->team['staf'];
    ($this->register)($stafUser)->assertCreated();
    app(ApprovalService::class)->act(TrainingParticipant::first()->approvalRequest, $this->team['kasi'][0], Act::REJECT, 'Tidak relevan');
    ($this->register)($this->team['other'][0])->assertCreated(); // kursi dilepas

    Sanctum::actingAs($this->team['other'][0]);
    $this->deleteJson("/api/v1/trainings/{$this->training->public_id}/register")->assertOk()->assertJsonPath('data.status', 'CANCELLED');
    ($this->register)($this->hrTraining)->assertForbidden(); // tanpa data karyawan
});

it('rejects registration for ended trainings and users without an employee record', function () {
    $past = Training::factory()->create(['start_date' => today()->subWeek(), 'end_date' => today()->subDay()]);
    ($this->register)($this->team['staf'][0], $past)->assertStatus(422)->assertJsonPath('error.code', 'TRAINING_ENDED');
});

it('records attendance/score only for approved participants, by hr_training', function () {
    [$stafUser, $staf] = $this->team['staf'];
    ($this->register)($stafUser)->assertCreated();
    $url = "/api/v1/trainings/{$this->training->public_id}/participants/{$staf->public_id}";

    Sanctum::actingAs($this->hrTraining);
    $this->patchJson($url, ['status' => 'COMPLETED', 'score' => 88.5])->assertStatus(409)->assertJsonPath('error.code', 'PARTICIPANT_NOT_APPROVED');
    ($this->approve)($staf, $this->training);
    $this->patchJson($url, ['status' => 'WRONG'])->assertStatus(422);
    $this->patchJson($url, ['status' => 'COMPLETED', 'score' => 88.5])->assertOk()->assertJsonPath('data.status', 'COMPLETED')->assertJsonPath('data.score', '88.50');
    $this->getJson("/api/v1/trainings/{$this->training->public_id}/participants")->assertOk()->assertJsonCount(1, 'data');

    Sanctum::actingAs($stafUser); // bukan training.manage
    $this->patchJson($url, ['status' => 'COMPLETED'])->assertForbidden();
    $this->getJson("/api/v1/trainings/{$this->training->public_id}/participants")->assertForbidden();
});

it('stores a certificate privately with an expiry date and serves it only to the owner and hr_training', function () {
    [$stafUser, $staf] = $this->team['staf'];
    ($this->register)($stafUser)->assertCreated();
    ($this->approve)($staf, $this->training);
    $pdf = fn () => UploadedFile::fake()->createWithContent('sert.pdf', "%PDF-1.4\n%%EOF");

    Sanctum::actingAs($this->hrTraining);
    $url = "/api/v1/trainings/{$this->training->public_id}/participants/{$staf->public_id}/certificate";
    $this->postJson($url, ['name' => 'K3'])->assertStatus(422)->assertJsonValidationErrors(['file'], 'error.details');
    file_put_contents($path = tempnam(sys_get_temp_dir(), 'x'), '<?php echo 1;'); // isi bukan PDF/gambar walau mengaku application/pdf
    $this->postJson($url, ['name' => 'K3', 'file' => new UploadedFile($path, 'x.pdf', 'application/pdf', null, true)])->assertStatus(422)->assertJsonValidationErrors(['file'], 'error.details');
    $id = $this->postJson($url, ['name' => 'K3', 'issued_at' => '2026-12-01', 'expires_at' => '2028-12-01', 'file' => $pdf()])
        ->assertCreated()->assertJsonPath('data.expires_at', '2028-12-01')->assertJsonPath('data.has_file', true)->json('data.id');

    $cert = Certification::query()->where('public_id', $id)->firstOrFail();
    $doc = Document::findOrFail($cert->document_id);
    expect($doc->category->value)->toBe('CERTIFICATE')->and($doc->employee_id)->toBe($staf->id)->and($doc->path)->toStartWith('certificates/');
    Storage::disk('local')->assertExists($doc->path);
    expect(TrainingParticipant::first()->certificate_document_id)->toBe($doc->id);

    Sanctum::actingAs($stafUser);
    $this->get("/api/v1/certifications/$id/file")->assertOk();
    $this->getJson('/api/v1/certifications')->assertOk()->assertJsonCount(1, 'data');
    Sanctum::actingAs($this->team['other'][0]); // IDOR
    $this->get("/api/v1/certifications/$id/file")->assertNotFound();
    $this->getJson('/api/v1/certifications')->assertOk()->assertJsonCount(0, 'data');
    Sanctum::actingAs($this->hrTraining);
    $this->get("/api/v1/certifications/$id/file")->assertOk();
    $this->getJson('/api/v1/certifications?scope=all')->assertOk()->assertJsonCount(1, 'data');
});

it('lets an employee upload their own certification but not for someone else', function () {
    [$stafUser, $staf] = $this->team['staf'];
    $body = fn ($o = []) => ['name' => 'ISO 9001', 'expires_at' => '2027-06-01', 'file' => UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\n%%EOF"), ...$o];
    Sanctum::actingAs($stafUser);

    $this->postJson('/api/v1/certifications', $body(['employee_id' => $this->team['other'][1]->public_id]))->assertCreated(); // diabaikan: tetap milik sendiri
    expect(Certification::first()->employee_id)->toBe($staf->id);
    $this->postJson('/api/v1/certifications', $body(['expires_at' => '2020-01-01', 'issued_at' => '2021-01-01']))->assertStatus(422);

    Sanctum::actingAs($this->hrTraining);
    $this->postJson('/api/v1/certifications', $body(['employee_id' => $this->team['other'][1]->public_id]))->assertCreated();
    expect(Certification::query()->where('employee_id', $this->team['other'][1]->id)->exists())->toBeTrue();
});

it('shows only own enrollments (IDOR)', function () {
    ($this->register)($this->team['staf'][0])->assertCreated();
    Sanctum::actingAs($this->team['other'][0]);
    $this->getJson('/api/v1/training-enrollments')->assertOk()->assertJsonCount(0, 'data');
    Sanctum::actingAs($this->team['staf'][0]);
    $this->getJson('/api/v1/training-enrollments')->assertOk()->assertJsonCount(1, 'data');
});

it('reminds owners and hr_training of certifications expiring in 60 and 30 days, once per day', function () {
    $mk = fn (int $days, Employee $e) => Certification::factory()->create(['employee_id' => $e->id, 'expires_at' => today(config('hcms.display_timezone'))->addDays($days), 'issued_at' => today(config('hcms.display_timezone'))->subYear()]);
    $c60 = $mk(60, $this->team['staf'][1]);
    $c30 = $mk(30, $this->team['other'][1]);
    $mk(45, $this->team['staf'][1]);
    $mk(10, $this->team['staf'][1]);

    $this->artisan('certifications:remind-expiring')->expectsOutput('4 pengingat sertifikasi dikirim.')->assertSuccessful(); // 2 sertifikat × (pemilik + hr_training)
    expect($this->team['staf'][0]->notifications)->toHaveCount(1)->and($this->team['staf'][0]->notifications[0]->data['days'])->toBe(60);
    expect($this->team['other'][0]->notifications)->toHaveCount(1)->and($this->hrTraining->notifications)->toHaveCount(2);

    $this->artisan('certifications:remind-expiring')->expectsOutput('0 pengingat sertifikasi dikirim.')->assertSuccessful();
});

it('serves the web pages for training', function () {
    $staf = $this->team['staf'][0];
    $this->actingAs($staf)->get(route('trainings.index'))->assertOk()->assertSee($this->training->title);
    $this->get(route('trainings.show', $this->training))->assertOk();
    $this->post(route('trainings.register', $this->training))->assertRedirect(route('trainings.show', $this->training));
    $this->get(route('training-enrollments.index'))->assertOk()->assertSee($this->training->title);
    $this->get(route('certifications.index'))->assertOk();
    $this->get(route('trainings.manage'))->assertForbidden();
    $this->post(route('trainings.store'), [])->assertForbidden();

    $this->actingAs($this->team['other'][0])->post(route('trainings.register', $this->training))->assertSessionHasErrors('register'); // penuh
    $this->actingAs($this->hrTraining)->get(route('trainings.manage'))->assertOk();
    $this->get(route('trainings.create'))->assertOk();
    $this->get(route('trainings.show', $this->training))->assertOk()->assertSee($this->team['staf'][1]->full_name);
    $this->post(route('trainings.store'), ['title' => 'Web', 'type' => 'INTERNAL', 'start_date' => '2027-03-01', 'end_date' => '2027-03-01'])->assertRedirect();
    expect(Training::query()->where('title', 'Web')->exists())->toBeTrue();
});
