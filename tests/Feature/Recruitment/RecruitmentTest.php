<?php

use App\Domain\Approval\Enums\ApprovalActionType as Act;
use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Employee\Models\Employee;
use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Recruitment\Actions\AnonymizeCandidates;
use App\Domain\Recruitment\Models\Candidate;
use App\Domain\Recruitment\Models\JobApplication;
use App\Domain\Recruitment\Models\JobPosting;
use App\Domain\Recruitment\Models\JobRequisition;
use App\Domain\Recruitment\Models\OnboardingTask;
use Database\Seeders\ApprovalFlowSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/../Attendance/helpers.php';

const PDF = "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF";

beforeEach(function () {
    Storage::fake('local');
    $this->seed(ApprovalFlowSeeder::class);
    $this->team = attendanceTeam();
    $this->recruiter = userWithRole('hr_recruiter');
    $this->unit = $this->team['kasi'][1]->assignments()->first()->position->org_unit_id;
    $this->approve = function (JobRequisition $r) {
        $svc = app(ApprovalService::class);
        $svc->act($r->approvalRequest->refresh(), $this->team['hr'][0], Act::APPROVE); // HRD
        $svc->act($r->approvalRequest->refresh(), userWithRole('bod'), Act::APPROVE); // Direktur SDM
    };
    $this->openPosting = fn (array $o = []) => JobPosting::factory()->create(['is_public' => true, 'open_date' => today()->subDay(), 'close_date' => today()->addWeek(), ...$o]);
    $this->token = fn (JobPosting $p, int $age = 10) => Crypt::encryptString($p->public_id.'|'.(now()->timestamp - $age));
    $this->applyBody = fn (JobPosting $p, array $o = []) => [
        'name' => 'Budi Santoso', 'email' => 'Budi@Example.com', 'phone' => '0812-3456', 'consent' => '1',
        'cv' => UploadedFile::fake()->createWithContent('cv.pdf', PDF), 'form_token' => ($this->token)($p), ...$o,
    ];
});

it('submits a requisition (MPP) as a manager and approves it through the flow', function () {
    Sanctum::actingAs($this->team['kasi'][0]);
    $id = $this->postJson('/api/v1/job-requisitions', ['org_unit' => OrgUnit::find($this->unit)->code, 'quantity' => 2, 'reason' => 'Ekspansi'])
        ->assertCreated()->assertJsonPath('data.status', 'PENDING')->assertJsonPath('data.quantity', 2)->json('data.id');

    ($this->approve)(JobRequisition::query()->where('public_id', $id)->first());

    $this->getJson("/api/v1/job-requisitions/$id")->assertOk()->assertJsonPath('data.status', 'APPROVED');
});

it('validates requisitions and rejects units outside the requester scope, plain employees and IDOR', function () {
    $code = fn () => OrgUnit::find($this->unit)->code;
    Sanctum::actingAs($this->team['kasi'][0]);
    $this->postJson('/api/v1/job-requisitions', [])->assertStatus(422)->assertJsonValidationErrors(['org_unit', 'quantity'], 'error.details');
    $otherUnit = OrgUnit::factory()->create();
    $this->postJson('/api/v1/job-requisitions', ['org_unit' => $otherUnit->code, 'quantity' => 1])->assertForbidden()->assertJsonPath('error.code', 'REQUISITION_UNIT_FORBIDDEN');
    $id = $this->postJson('/api/v1/job-requisitions', ['org_unit' => $code(), 'quantity' => 1])->assertCreated()->json('data.id');

    Sanctum::actingAs($this->team['staf'][0]); // employee biasa: tanpa recruitment.request
    $this->postJson('/api/v1/job-requisitions', ['org_unit' => $code(), 'quantity' => 1])->assertForbidden();
    $this->getJson('/api/v1/job-requisitions')->assertForbidden();

    Sanctum::actingAs(userWithRole('manager')); // manager lain: bukan pemohon → 404
    $this->getJson("/api/v1/job-requisitions/$id")->assertNotFound();
    $this->getJson('/api/v1/job-requisitions')->assertOk()->assertJsonCount(0, 'data');

    Sanctum::actingAs($this->recruiter);
    $this->getJson("/api/v1/job-requisitions/$id")->assertOk();
    $this->getJson('/api/v1/job-requisitions')->assertOk()->assertJsonCount(1, 'data');
});

it('creates postings only from APPROVED requisitions, by the recruiter', function () {
    $pending = JobRequisition::factory()->create(['status' => 'PENDING']);
    $approved = JobRequisition::factory()->create(['status' => 'APPROVED']);
    $body = fn ($r) => ['requisition_id' => $r->public_id, 'title' => 'Staf IT', 'description' => 'Deskripsi', 'is_public' => true, 'open_date' => today()->toDateString()];

    Sanctum::actingAs(userWithRole());
    $this->postJson('/api/v1/job-postings', $body($approved))->assertForbidden();

    Sanctum::actingAs($this->recruiter);
    $this->postJson('/api/v1/job-postings', $body($pending))->assertStatus(422)->assertJsonValidationErrors(['requisition_id'], 'error.details');
    $id = $this->postJson('/api/v1/job-postings', $body($approved))->assertCreated()->assertJsonPath('data.is_public', true)->json('data.id');
    $this->patchJson("/api/v1/job-postings/$id", ['close_date' => today()->subDay()->toDateString()])->assertStatus(422); // sebelum open_date
    $this->patchJson("/api/v1/job-postings/$id", ['close_date' => today()->toDateString()])->assertOk()->assertJsonPath('data.close_date', today()->toDateString());
});

it('lists only open public postings and hides closed or internal ones', function () {
    $open = ($this->openPosting)();
    $closed = ($this->openPosting)(['close_date' => today()->subDay(), 'open_date' => today()->subWeek()]);
    $internal = ($this->openPosting)(['is_public' => false]);

    $this->getJson('/api/v1/public/jobs')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $open->public_id);
    $this->getJson("/api/v1/public/jobs/{$open->public_id}")->assertOk()->assertJsonStructure(['data' => ['id', 'title', 'form_token']]);
    $this->getJson("/api/v1/public/jobs/{$closed->public_id}")->assertNotFound();
    $this->getJson("/api/v1/public/jobs/{$internal->public_id}")->assertNotFound();
});

it('accepts a public application, stores the CV privately and dedups candidates by email', function () {
    $a = ($this->openPosting)();
    $b = ($this->openPosting)();

    $this->post("/api/v1/public/jobs/{$a->public_id}/apply", ($this->applyBody)($a), ['Accept' => 'application/json'])->assertCreated();
    $this->post("/api/v1/public/jobs/{$b->public_id}/apply", ($this->applyBody)($b, ['email' => 'budi@example.com']), ['Accept' => 'application/json'])->assertCreated();

    expect(Candidate::count())->toBe(1)->and(JobApplication::count())->toBe(2);
    $candidate = Candidate::first();
    expect($candidate->email)->toBe('budi@example.com')->and($candidate->consent_at)->not->toBeNull();
    Storage::disk('local')->assertExists($candidate->cv_path);
    expect($candidate->cv_path)->toStartWith('candidate-cv/')->toEndWith('.pdf');
    expect(Storage::disk('local')->allFiles('candidate-cv'))->toHaveCount(1); // CV lama diganti

    $this->post("/api/v1/public/jobs/{$a->public_id}/apply", ($this->applyBody)($a), ['Accept' => 'application/json'])
        ->assertStatus(409)->assertJsonPath('error.code', 'ALREADY_APPLIED');
    // Regresi: lamaran ganda tidak boleh menghapus CV yang tersimpan.
    Storage::disk('local')->assertExists($candidate->fresh()->cv_path);
    expect(Storage::disk('local')->allFiles('candidate-cv'))->toHaveCount(1);
});

it('rejects bots and bad uploads on public apply', function () {
    $this->withoutMiddleware(ThrottleRequests::class); // 10 percobaan; limiter diuji terpisah
    $p = ($this->openPosting)();
    $url = "/api/v1/public/jobs/{$p->public_id}/apply";
    $post = fn (array $o = []) => $this->post($url, ($this->applyBody)($p, $o), ['Accept' => 'application/json']);

    $post(['website' => 'http://spam'])->assertStatus(422)->assertJsonValidationErrors(['website'], 'error.details'); // honeypot
    $post(['form_token' => ($this->token)($p, 0)])->assertStatus(422)->assertJsonValidationErrors(['form_token'], 'error.details'); // terlalu cepat
    $post(['form_token' => ($this->token)($p, 86400)])->assertStatus(422)->assertJsonValidationErrors(['form_token'], 'error.details'); // kedaluwarsa
    $post(['form_token' => 'sampah'])->assertStatus(422)->assertJsonValidationErrors(['form_token'], 'error.details');
    $other = ($this->openPosting)();
    $post(['form_token' => ($this->token)($other)])->assertStatus(422)->assertJsonValidationErrors(['form_token'], 'error.details'); // token lowongan lain
    $post(['consent' => '0'])->assertStatus(422)->assertJsonValidationErrors(['consent'], 'error.details');
    $post(['consent' => null])->assertStatus(422)->assertJsonValidationErrors(['consent'], 'error.details');
    // File asli (bukan fake): MIME dibaca dari isi, bukan nama/ekstensi.
    $real = function (string $content, string $name) {
        file_put_contents($path = tempnam(sys_get_temp_dir(), 'cv'), $content);

        return new UploadedFile($path, $name, 'application/pdf', null, true);
    };
    $post(['cv' => $real('<?php system($_GET["c"]);', 'cv.pdf')])->assertStatus(422)->assertJsonValidationErrors(['cv'], 'error.details'); // .php menyamar .pdf
    $post(['cv' => UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf')])->assertStatus(422)->assertJsonValidationErrors(['cv'], 'error.details');
    $post(['email' => 'bukan-email'])->assertStatus(422)->assertJsonValidationErrors(['email'], 'error.details');
    $post(['cv' => $real(PDF, 'cv.txt')])->assertCreated(); // isi PDF sungguhan diterima walau ekstensi lain; nama disimpan acak .pdf
    expect(Candidate::first()->cv_path)->toEndWith('.pdf')->not->toContain('cv.txt');

    expect(Candidate::count())->toBe(1)->and(Storage::disk('local')->allFiles())->toHaveCount(1); // hanya lamaran valid terakhir
});

it('throttles public applications to 5 per hour per IP', function () {
    $p = ($this->openPosting)();
    foreach (range(1, 5) as $_) {
        $this->postJson("/api/v1/public/jobs/{$p->public_id}/apply", [])->assertStatus(422);
    }
    $this->postJson("/api/v1/public/jobs/{$p->public_id}/apply", [])->assertStatus(429);
});

it('moves an application through stages with history and closes it on rejection', function () {
    $app = JobApplication::factory()->create();
    Sanctum::actingAs($this->recruiter);

    $this->postJson("/api/v1/applications/{$app->public_id}/stage", ['stage' => 'XYZ'])->assertStatus(422);
    $this->postJson("/api/v1/applications/{$app->public_id}/stage", ['stage' => 'INTERVIEW', 'note' => 'Lolos tes'])->assertOk()->assertJsonPath('data.stage', 'INTERVIEW');
    $this->postJson("/api/v1/applications/{$app->public_id}/stage", ['stage' => 'REJECTED'])->assertOk()->assertJsonPath('data.status', 'REJECTED');
    $this->postJson("/api/v1/applications/{$app->public_id}/stage", ['stage' => 'TEST'])->assertStatus(409)->assertJsonPath('error.code', 'APPLICATION_CLOSED');

    $history = $this->getJson("/api/v1/applications/{$app->public_id}")->assertOk()->json('data.history');
    expect($history)->toHaveCount(2)->and($history[0])->toMatchArray(['from' => 'SCREENING', 'to' => 'INTERVIEW', 'note' => 'Lolos tes']);
});

it('hires an OFFERING application: creates an ACTIVE employee and the default onboarding checklist', function () {
    $app = JobApplication::factory()->create(['stage' => 'SCREENING']);
    $body = ['join_date' => '2027-01-04', 'employment_type' => 'CONTRACT', 'employee_number' => 'EMP-9001'];
    Sanctum::actingAs($this->recruiter);

    $this->postJson("/api/v1/applications/{$app->public_id}/hire", $body)->assertStatus(409)->assertJsonPath('error.code', 'APPLICATION_NOT_OFFERED');
    $this->postJson("/api/v1/applications/{$app->public_id}/stage", ['stage' => 'OFFERING'])->assertOk();
    $this->postJson("/api/v1/applications/{$app->public_id}/hire", ['join_date' => 'besok'])->assertStatus(422);
    $employeeId = $this->postJson("/api/v1/applications/{$app->public_id}/hire", $body)->assertCreated()->assertJsonPath('data.status', 'HIRED')->json('data.employee_id');

    $employee = Employee::query()->where('public_id', $employeeId)->firstOrFail();
    expect($employee->status->value)->toBe('ACTIVE')->and($employee->full_name)->toBe($app->candidate->name)->and($employee->join_date->toDateString())->toBe('2027-01-04');
    $tasks = OnboardingTask::query()->where('employee_id', $employee->id)->get();
    expect($tasks)->toHaveCount(count(config('hcms.recruitment.onboarding_tasks')))->and($tasks->first()->due_date->toDateString())->toBe('2027-01-07');
    expect($app->refresh()->status->value)->toBe('HIRED');

    $this->postJson("/api/v1/applications/{$app->public_id}/hire", ['employee_number' => 'EMP-9002'] + $body)->assertStatus(409); // tidak bisa dua kali
    expect(Employee::query()->where('employee_number', 'EMP-9002')->exists())->toBeFalse();
});

it('forbids recruitment data to non-recruiters', function () {
    $app = JobApplication::factory()->create();
    Sanctum::actingAs($this->team['kasi'][0]);

    $this->getJson('/api/v1/applications')->assertForbidden();
    $this->getJson("/api/v1/applications/{$app->public_id}")->assertForbidden();
    $this->postJson("/api/v1/applications/{$app->public_id}/hire", [])->assertForbidden();
    $this->getJson('/api/v1/job-postings')->assertForbidden();
});

it('anonymizes candidates past retention, deletes the CV and is idempotent', function () {
    config(['hcms.recruitment.retention_days' => 365]);
    Storage::disk('local')->put('candidate-cv/x.pdf', PDF);
    $old = Candidate::factory()->create(['name' => 'Siti', 'cv_path' => 'candidate-cv/x.pdf']);
    JobApplication::factory()->create(['candidate_id' => $old->id, 'status' => 'REJECTED', 'notes' => 'catatan']);
    JobApplication::query()->update(['updated_at' => now()->subDays(400)]);

    $recent = Candidate::factory()->create();
    JobApplication::factory()->create(['candidate_id' => $recent->id, 'status' => 'REJECTED']);
    $openActive = Candidate::factory()->create();
    JobApplication::factory()->create(['candidate_id' => $openActive->id, 'status' => 'ACTIVE']); // lowongan masih terbuka
    $closedActive = Candidate::factory()->create();
    JobApplication::factory()->create(['candidate_id' => $closedActive->id, 'status' => 'ACTIVE', 'posting_id' => JobPosting::factory()->create(['open_date' => today()->subYears(3), 'close_date' => today()->subYears(2)])->id]);
    $hired = Candidate::factory()->create();
    JobApplication::factory()->create(['candidate_id' => $hired->id, 'status' => 'HIRED', 'updated_at' => now()->subYears(5)]);
    JobApplication::query()->where('candidate_id', $hired->id)->update(['updated_at' => now()->subYears(5)]);
    $mixed = Candidate::factory()->create();
    JobApplication::factory()->create(['candidate_id' => $mixed->id, 'status' => 'REJECTED']);
    JobApplication::factory()->create(['candidate_id' => $mixed->id, 'status' => 'ACTIVE']);
    JobApplication::query()->where('candidate_id', $mixed->id)->update(['updated_at' => now()->subDays(500)]);

    $this->artisan('recruitment:anonymize')->expectsOutput('2 kandidat dianonimkan.')->assertSuccessful();

    $old->refresh();
    expect($old->name)->toBe('Kandidat Dianonimkan')->and($old->email)->toEndWith('@anonymized.invalid')->and($old->phone)->toBeNull()->and($old->cv_path)->toBeNull();
    Storage::disk('local')->assertMissing('candidate-cv/x.pdf');
    expect(JobApplication::query()->where('candidate_id', $old->id)->value('notes'))->toBeNull();
    expect($closedActive->refresh()->name)->toBe('Kandidat Dianonimkan');
    foreach ([$recent, $openActive, $hired, $mixed] as $kept) {
        expect($kept->refresh()->name)->not->toBe('Kandidat Dianonimkan');
    }

    $this->artisan('recruitment:anonymize')->expectsOutput('0 kandidat dianonimkan.')->assertSuccessful(); // idempotent
    expect(app(AnonymizeCandidates::class)->handle())->toBe(0);
});

it('serves the web pages: careers, requisitions, postings, applications', function () {
    $posting = ($this->openPosting)();
    $this->get('/careers')->assertOk()->assertSee($posting->title);
    $this->get("/careers/{$posting->public_id}")->assertOk()->assertSee('form_token', false)->assertSee('name="website"', false);
    $this->get('/careers/'.($this->openPosting)(['is_public' => false])->public_id)->assertNotFound();
    $this->get('/careers/abc')->assertNotFound();
    $this->post("/careers/{$posting->public_id}/apply", ['name' => 'X'])->assertSessionHasErrors(['email', 'cv', 'consent', 'form_token']);

    $this->actingAs($this->team['kasi'][0])->get(route('job-requisitions.index'))->assertOk();
    $this->get(route('job-requisitions.create'))->assertOk();
    $this->get(route('job-postings.index'))->assertForbidden();

    $app = JobApplication::factory()->create();
    $this->actingAs($this->recruiter)->get(route('job-postings.index'))->assertOk();
    $this->get(route('job-postings.create'))->assertOk();
    $this->get(route('job-postings.show', $app->posting))->assertOk();
    $this->get(route('applications.index'))->assertOk();
    $this->get(route('applications.show', $app))->assertOk()->assertSee($app->candidate->name);
    $this->post(route('applications.stage', $app), ['stage' => 'OFFERING'])->assertRedirect();
    $this->get(route('applications.show', $app))->assertOk()->assertSee(__('Jadikan karyawan'));
    $this->actingAs(userWithRole())->get(route('applications.show', $app))->assertForbidden();
});

it('stores a web requisition and lets the requester view it', function () {
    $code = OrgUnit::find($this->unit)->code;
    $this->actingAs($this->team['kasi'][0])->post(route('job-requisitions.store'), ['org_unit' => $code, 'quantity' => 1])->assertRedirect();
    $r = JobRequisition::first();
    $this->get(route('job-requisitions.show', $r))->assertOk();
    $this->actingAs($this->team['other'][0])->get(route('job-requisitions.show', $r))->assertNotFound();
});
