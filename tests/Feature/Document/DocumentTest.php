<?php

use App\Domain\Document\Actions\RemindExpiringDocuments;
use App\Domain\Document\Models\Document;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

require_once __DIR__.'/../Attendance/helpers.php';

beforeEach(function () {
    Storage::fake('local');
    $this->team = attendanceTeam();
    [$this->hr] = $this->team['hr'];
    [$this->kasi] = $this->team['kasi'];
    [$this->stafUser, $this->staf] = $this->team['staf'];
    [$this->otherUser, $this->other] = $this->team['other'];
    $this->pdf = fn () => UploadedFile::fake()->createWithContent('kontrak.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    $this->upload = fn ($employee, array $over = []) => $this->postJson("/api/v1/employees/{$employee->public_id}/documents", $over + [
        'category' => 'CONTRACT', 'title' => 'Kontrak PKWT', 'file' => ($this->pdf)(),
    ]);
    $this->docFor = fn ($employee, string $cat) => Document::factory()->create(['employee_id' => $employee->id, 'category' => $cat, 'path' => "documents/$cat.pdf"]);
});

it('lets HR upload a PDF with a random private filename and audit log', function () {
    Sanctum::actingAs($this->hr);

    $id = ($this->upload)($this->staf)->assertCreated()->assertJsonPath('data.mime', 'application/pdf')
        ->assertJsonMissingPath('data.path')->json('data.id');
    $doc = Document::where('public_id', $id)->firstOrFail();

    expect($doc->path)->toMatch('#^documents/[0-9a-f-]{36}\.pdf$#');
    Storage::disk('local')->assertExists($doc->path);
    expect(Activity::where('event', 'document.uploaded')->exists())->toBeTrue();
});

it('rejects a php file renamed to .jpg, oversized files and non-HR uploaders', function () {
    Sanctum::actingAs($this->hr);
    // UploadedFile::fake() menebak MIME dari nama; pakai file nyata agar yang diuji adalah deteksi dari isi.
    file_put_contents($tmp = tempnam(sys_get_temp_dir(), 'up'), '<?php system($_GET["c"]); ?>');
    $fake = new UploadedFile($tmp, 'foto.jpg', 'image/jpeg', null, true);
    ($this->upload)($this->staf, ['file' => $fake])->assertStatus(422)->assertJsonValidationErrors(['file'], 'error.details');
    ($this->upload)($this->staf, ['file' => UploadedFile::fake()->create('big.pdf', 5121, 'application/pdf')])->assertStatus(422);
    ($this->upload)($this->staf, [])->assertStatus(201);
    expect(Document::count())->toBe(1);

    Sanctum::actingAs($this->stafUser);
    ($this->upload)($this->staf)->assertForbidden();
});

it('owner reads own documents; cross-employee is 404', function () {
    ($this->docFor)($this->staf, 'KTP');
    ($this->docFor)($this->other, 'KTP');

    Sanctum::actingAs($this->stafUser);
    $this->getJson("/api/v1/employees/{$this->staf->public_id}/documents")->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/employees/{$this->other->public_id}/documents")->assertNotFound();
    $otherDoc = Document::where('employee_id', $this->other->id)->first();
    $this->getJson("/api/v1/documents/{$otherDoc->public_id}/download")->assertNotFound();
});

it('lets the atasan read only the allowed categories of subordinates, not other branches', function () {
    $sk = ($this->docFor)($this->staf, 'SK');
    $ktp = ($this->docFor)($this->staf, 'KTP');
    $otherSk = ($this->docFor)($this->other, 'SK');

    Sanctum::actingAs($this->kasi);
    $this->getJson("/api/v1/employees/{$this->staf->public_id}/documents")->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.category', 'SK');
    $this->getJson("/api/v1/documents/{$sk->public_id}/download")->assertOk();
    $this->getJson("/api/v1/documents/{$ktp->public_id}/download")->assertNotFound();
    $this->getJson("/api/v1/employees/{$this->other->public_id}/documents")->assertNotFound();
    $this->getJson("/api/v1/documents/{$otherSk->public_id}/download")->assertNotFound();
});

it('downloads via a 5-minute signed URL; tampered or expired URL is rejected', function () {
    $doc = ($this->docFor)($this->staf, 'SK');
    Storage::disk('local')->put($doc->path, '%PDF-isi');

    Sanctum::actingAs($this->stafUser);
    $url = $this->getJson("/api/v1/documents/{$doc->public_id}/download")->assertOk()->assertJsonPath('data.expires_in', 300)->json('data.url');

    $this->actingAs($this->stafUser, 'web')->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->actingAs($this->stafUser, 'web')->get($url.'x')->assertForbidden();
    $this->actingAs($this->otherUser, 'web')->get($url)->assertNotFound(); // URL bocor ≠ akses
    $this->travel(6)->minutes();
    $this->actingAs($this->stafUser, 'web')->get($url)->assertForbidden();
});

it('lets HR delete (soft delete, file kept, audited); others forbidden', function () {
    $doc = ($this->docFor)($this->staf, 'SK');

    Sanctum::actingAs($this->kasi);
    $this->deleteJson("/api/v1/documents/{$doc->public_id}")->assertForbidden();

    Sanctum::actingAs($this->hr);
    $this->deleteJson("/api/v1/documents/{$doc->public_id}")->assertNoContent();
    expect(Document::find($doc->id))->toBeNull()->and(Document::withTrashed()->find($doc->id))->not->toBeNull();
    expect(Activity::where('event', 'document.deleted')->exists())->toBeTrue();
});

it('renders own and employee document pages with proper authorization', function () {
    ($this->docFor)($this->staf, 'SK');

    $this->actingAs($this->stafUser)->get(route('documents.mine'))->assertOk()->assertSee('Unduh');
    $this->actingAs($this->stafUser)->get(route('employees.documents.index', $this->staf))->assertForbidden();
    $this->actingAs($this->hr)->get(route('employees.documents.index', $this->staf))->assertOk()->assertSee('Unggah dokumen');
    $this->actingAs($this->kasi)->get(route('employees.documents.index', $this->other))->assertNotFound();
});

it('reminds H-30 and H-7 to owner and HR, idempotent', function () {
    $this->travelTo(now(config('hcms.display_timezone'))->setTime(8, 0));
    $d30 = Document::factory()->create(['employee_id' => $this->staf->id, 'expires_at' => now(config('hcms.display_timezone'))->addDays(30)->toDateString()]);
    Document::factory()->create(['employee_id' => $this->staf->id, 'expires_at' => now(config('hcms.display_timezone'))->addDays(7)->toDateString()]);
    Document::factory()->create(['employee_id' => $this->staf->id, 'expires_at' => now(config('hcms.display_timezone'))->addDays(15)->toDateString()]);

    $this->artisan('documents:remind-expiring')->assertSuccessful();
    $count = fn ($u) => $u->notifications()->count();
    expect($count($this->stafUser))->toBe(2)->and($count($this->hr))->toBe(2)->and($count($this->kasi))->toBe(0);
    expect($this->stafUser->notifications()->first()->data['kind'])->toBe('document_expiring');

    app(RemindExpiringDocuments::class)->handle(); // jalan ulang di hari yang sama
    expect($count($this->stafUser))->toBe(2)->and($count($this->hr))->toBe(2);
    expect($d30->exists)->toBeTrue();
});
