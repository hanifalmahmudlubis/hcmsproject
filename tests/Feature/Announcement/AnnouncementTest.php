<?php

use App\Domain\Announcement\Models\Announcement;
use App\Domain\Announcement\Support\HtmlSanitizer;
use App\Domain\Organization\Models\OrgUnit;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/../Attendance/helpers.php';

beforeEach(function () {
    $this->team = attendanceTeam();
    [$this->hr] = $this->team['hr'];
    [$this->kasi, $this->kasiEmp] = $this->team['kasi'];
    [$this->stafUser, $this->staf] = $this->team['staf'];
    [$this->otherUser] = $this->team['other'];
    $this->ann = fn (array $over = []) => Announcement::factory()->create($over);
});

it('sanitizes XSS vectors while keeping whitelisted formatting', function () {
    $dirty = '<p onclick="x()">Halo <strong style="color:red">dunia</strong></p><script>alert(1)</script>'
        .'<img src=x onerror="alert(2)"><a href="javascript:alert(3)">j</a><a href="  JaVa&#x09;script:alert(4)">j2</a>'
        .'<a href="https://contoh.id/x" onmouseover="y()">ok</a><a href="mailto:hr@contoh.id">m</a><style>p{}</style><!-- c --><iframe src="//e"></iframe><div>teks <u>biasa</u></div>';

    $clean = HtmlSanitizer::clean($dirty);

    expect($clean)->not->toContain('script')->not->toContain('onerror')->not->toContain('onclick')->not->toContain('javascript')
        ->not->toContain('<img')->not->toContain('style')->not->toContain('iframe')->not->toContain('<div')->not->toContain('onmouseover')
        ->toContain('<strong>dunia</strong>')->toContain('href="https://contoh.id/x"')->toContain('href="mailto:hr@contoh.id"')
        ->toContain('teks biasa');
});

it('lets HR create with sanitized body; employees cannot', function () {
    Sanctum::actingAs($this->hr);
    $this->postJson('/api/v1/announcements', ['title' => 'Libur', 'body_html' => '<p>Isi</p><script>alert(1)</script>', 'is_pinned' => true])
        ->assertCreated()->assertJsonPath('data.body_html', '<p>Isi</p>')->assertJsonPath('data.audience', null)->assertJsonPath('data.is_pinned', true);
    $this->postJson('/api/v1/announcements', [])->assertStatus(422)->assertJsonValidationErrors(['title', 'body_html'], 'error.details');
    $this->postJson('/api/v1/announcements', ['title' => 'x', 'body_html' => '<script>a</script>'])->assertStatus(422);
    $this->postJson('/api/v1/announcements', ['title' => 'x', 'body_html' => '<p>a</p>', 'publish_at' => '2026-01-02T00:00:00Z', 'expire_at' => '2026-01-01T00:00:00Z'])->assertStatus(422);

    Sanctum::actingAs($this->stafUser);
    $this->postJson('/api/v1/announcements', ['title' => 'x', 'body_html' => '<p>a</p>'])->assertForbidden();
});

it('updates, including clearing the audience', function () {
    $a = ($this->ann)(['audience' => ['units' => [], 'bod_levels' => [1]]]);
    Sanctum::actingAs($this->hr);

    $this->patchJson("/api/v1/announcements/{$a->public_id}", ['title' => 'Baru', 'audience' => null])->assertOk()
        ->assertJsonPath('data.title', 'Baru')->assertJsonPath('data.audience', null);
    Sanctum::actingAs($this->stafUser);
    $this->patchJson("/api/v1/announcements/{$a->public_id}", ['title' => 'Z'])->assertForbidden();
});

it('shows only active announcements, pinned first', function () {
    $normal = ($this->ann)(['title' => 'Biasa', 'publish_at' => now()->subHour()]);
    $pinned = ($this->ann)(['title' => 'Pin', 'is_pinned' => true, 'publish_at' => now()->subDay()]);
    ($this->ann)(['title' => 'Mendatang', 'publish_at' => now()->addDay()]);
    ($this->ann)(['title' => 'Kedaluwarsa', 'publish_at' => now()->subDays(3), 'expire_at' => now()->subDay()]);

    Sanctum::actingAs($this->stafUser);
    $this->getJson('/api/v1/announcements')->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $pinned->public_id)->assertJsonPath('data.1.id', $normal->public_id)->assertJsonPath('data.0.is_read', false);
});

it('targets by unit (incl. child units) and BOD level', function () {
    $unitA = OrgUnit::factory()->create();
    $child = OrgUnit::factory()->create(['parent_id' => $unitA->id]);
    $kasiPos = $this->kasiEmp->assignments()->first()->position;
    $kasiPos->update(['org_unit_id' => $child->id]); // kasi di anak unit A; staf & other tanpa unit A
    $byUnit = ($this->ann)(['audience' => ['units' => [$unitA->code], 'bod_levels' => []]]);
    $byLevel = ($this->ann)(['audience' => ['units' => [], 'bod_levels' => [4]]]); // kasi = structural(4)
    $all = ($this->ann)();

    $ids = function ($user) {
        Sanctum::actingAs($user);

        return collect($this->getJson('/api/v1/announcements')->assertOk()->json('data'))->pluck('id')->all();
    };

    expect($ids($this->kasi))->toContain($byUnit->public_id, $byLevel->public_id, $all->public_id)
        ->and($ids($this->stafUser))->toBe([$all->public_id])
        ->and($ids($this->otherUser))->toBe([$all->public_id]);

    Sanctum::actingAs($this->stafUser);
    $this->postJson("/api/v1/announcements/{$byUnit->public_id}/read")->assertNotFound();
    $this->actingAs($this->stafUser)->get(route('announcements.show', $byLevel))->assertNotFound();
});

it('marks read idempotently and HR sees reader counts', function () {
    $a = ($this->ann)();
    Sanctum::actingAs($this->stafUser);
    $this->postJson("/api/v1/announcements/{$a->public_id}/read")->assertOk();
    $this->postJson("/api/v1/announcements/{$a->public_id}/read")->assertOk();
    $this->getJson('/api/v1/announcements')->assertJsonPath('data.0.is_read', true);
    Sanctum::actingAs($this->otherUser);
    $this->postJson("/api/v1/announcements/{$a->public_id}/read")->assertOk();

    expect($a->reads()->count())->toBe(2);
    Sanctum::actingAs($this->hr);
    $this->getJson('/api/v1/announcements?scope=manage')->assertOk()->assertJsonPath('data.0.reads_count', 2);
    Sanctum::actingAs($this->stafUser);
    $this->getJson('/api/v1/announcements?scope=manage')->assertForbidden();
});

it('renders web pages: list, detail marks read, manage & forms for HR only', function () {
    $a = ($this->ann)(['title' => 'Info Penting', 'body_html' => '<p>Isi <strong>tebal</strong></p>']);

    $this->actingAs($this->stafUser)->get(route('announcements.index'))->assertOk()->assertSee('Info Penting');
    $this->actingAs($this->stafUser)->get(route('announcements.show', $a))->assertOk()->assertSee('<strong>tebal</strong>', false);
    expect($a->reads()->count())->toBe(1);

    $this->actingAs($this->stafUser)->get(route('announcements.manage'))->assertForbidden();
    $this->actingAs($this->stafUser)->get(route('announcements.create'))->assertForbidden();
    $this->actingAs($this->hr)->get(route('announcements.manage'))->assertOk()->assertSee('Info Penting');
    $this->actingAs($this->hr)->get(route('announcements.create'))->assertOk();
    $this->actingAs($this->hr)->get(route('announcements.edit', $a))->assertOk();

    $this->actingAs($this->hr)->post(route('announcements.store'), ['audience_present' => 1, 'title' => 'Baru', 'body_html' => '<p>x</p><script>1</script>', 'is_pinned' => 0])
        ->assertRedirect(route('announcements.manage'));
    expect(Announcement::where('title', 'Baru')->first())->body_html->toBe('<p>x</p>')->audience->toBeNull();
    $this->actingAs($this->stafUser)->post(route('announcements.store'), ['title' => 'x', 'body_html' => '<p>a</p>'])->assertForbidden();
});
