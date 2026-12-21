<?php

use App\Domain\Organization\Models\OrgUnit;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

it('returns the unit tree to org.view users', function () {
    $root = OrgUnit::factory()->create(['code' => 'DIR']);
    OrgUnit::factory()->create(['code' => 'DIV', 'parent_id' => $root->id]);
    Sanctum::actingAs(userWithRole('manager'));

    $this->getJson('/api/v1/org-units?tree=1')->assertOk()
        ->assertJsonPath('data.0.code', 'DIR')
        ->assertJsonPath('data.0.children.0.code', 'DIV')
        ->assertJsonPath('data.0.children.0.parent_code', 'DIR')
        ->assertJsonMissingPath('data.0.id');
});

it('forbids unit list and changes without permission', function () {
    $unit = OrgUnit::factory()->create();
    Sanctum::actingAs(userWithRole());
    $this->getJson('/api/v1/org-units')->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');

    Sanctum::actingAs(userWithRole('manager'));
    $this->postJson('/api/v1/org-units', [])->assertForbidden();
    $this->patchJson("/api/v1/org-units/{$unit->code}", ['name' => 'X'])->assertForbidden();
});

it('creates a child unit and writes an audit log', function () {
    OrgUnit::factory()->create(['code' => 'DIR']);
    Sanctum::actingAs(userWithRole('hr_admin'));

    $this->postJson('/api/v1/org-units', [
        'code' => 'DIV-OPS', 'name' => 'Divisi Operasi', 'level_name' => 'Divisi',
        'parent_code' => 'DIR', 'effective_from' => '2026-01-01',
    ])->assertCreated()->assertJsonPath('data.parent_code', 'DIR')->assertJsonPath('data.is_active', true);

    expect(OrgUnit::firstWhere('code', 'DIV-OPS')->parent->code)->toBe('DIR')
        ->and(Activity::where('description', 'org_unit.created')->exists())->toBeTrue();
});

it('validates unit input', function () {
    OrgUnit::factory()->create(['code' => 'DIR']);
    Sanctum::actingAs(userWithRole('hr_admin'));

    $this->postJson('/api/v1/org-units', ['code' => 'DIR', 'name' => '', 'parent_code' => 'NOPE', 'effective_from' => '01-01-2026'])
        ->assertUnprocessable()->assertJsonPath('error.code', 'VALIDATION_FAILED')
        ->assertJsonValidationErrors(['code', 'name', 'level_name', 'parent_code', 'effective_from'], 'error.details');
});

it('rejects a parent that would create a cycle', function () {
    $a = OrgUnit::factory()->create(['code' => 'A']);
    $b = OrgUnit::factory()->create(['code' => 'B', 'parent_id' => $a->id]);
    OrgUnit::factory()->create(['code' => 'C', 'parent_id' => $b->id]);
    Sanctum::actingAs(userWithRole('hr_admin'));

    $this->patchJson('/api/v1/org-units/A', ['parent_code' => 'C'])->assertUnprocessable()
        ->assertJsonValidationErrors(['parent_code'], 'error.details');
    $this->patchJson('/api/v1/org-units/A', ['parent_code' => 'A'])->assertUnprocessable();
    expect($a->fresh()->parent_id)->toBeNull();
});

it('deactivates a unit via effective_to instead of deleting it', function () {
    $unit = OrgUnit::factory()->create(['code' => 'OLD', 'effective_from' => '2020-01-01']);
    Sanctum::actingAs(userWithRole('hr_admin'));

    $this->patchJson('/api/v1/org-units/OLD', ['effective_to' => '2021-01-01'])->assertOk()->assertJsonPath('data.is_active', false);
    $this->patchJson('/api/v1/org-units/OLD', ['effective_to' => '2019-01-01'])->assertUnprocessable();
    $this->deleteJson('/api/v1/org-units/OLD')->assertStatus(405);
    expect($unit->fresh()->trashed())->toBeFalse();
});

it('renders the web unit pages and saves through the form', function () {
    $unit = OrgUnit::factory()->create(['code' => 'DIR', 'name' => 'Direktorat Utama']);
    $hr = userWithRole('hr_admin');

    $this->actingAs(userWithRole('manager'))->get('/org-units')->assertOk()->assertSee('Direktorat Utama')->assertDontSee(__('Tambah unit'));
    $this->actingAs(userWithRole())->get('/org-units')->assertForbidden();
    $this->actingAs(userWithRole('manager'))->get('/org-units/DIR/edit')->assertForbidden();

    $this->actingAs($hr)->get('/org-units/DIR/edit')->assertOk();
    $this->actingAs($hr)->patch('/org-units/DIR', ['name' => 'Direksi'])->assertRedirect('/org-units');
    expect($unit->fresh()->name)->toBe('Direksi');

    $this->actingAs($hr)->from('/org-units')->post('/org-units', ['code' => 'bad code!'])->assertRedirect('/org-units')->assertSessionHasErrors(['code', 'name']);
});
