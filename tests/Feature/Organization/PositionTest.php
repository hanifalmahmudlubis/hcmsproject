<?php

use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Organization\Models\Position;
use Laravel\Sanctum\Sanctum;

beforeEach(fn () => $this->unit = OrgUnit::factory()->create(['code' => 'DIV']));

it('applies overtime and structural defaults from bod_level', function (?int $level, bool $structural, bool $overtime) {
    Sanctum::actingAs(userWithRole('hr_admin'));

    $this->postJson('/api/v1/positions', ['code' => 'P1', 'name' => 'Jabatan', 'org_unit_code' => 'DIV', 'bod_level' => $level])
        ->assertCreated()
        ->assertJsonPath('data.bod_level', $level)
        ->assertJsonPath('data.is_structural', $structural)
        ->assertJsonPath('data.overtime_eligible', $overtime)
        ->assertJsonPath('data.org_unit_code', 'DIV');
})->with([
    'BOD' => [0, true, false],
    'BOD-3' => [3, true, false],
    'BOD-4' => [4, true, true],
    'non-structural' => [null, false, true],
]);

it('keeps an explicit overtime_eligible value', function () {
    Sanctum::actingAs(userWithRole('hr_admin'));

    $this->postJson('/api/v1/positions', ['code' => 'P1', 'name' => 'X', 'org_unit_code' => 'DIV', 'bod_level' => 2, 'overtime_eligible' => true])
        ->assertCreated()->assertJsonPath('data.overtime_eligible', true);
});

it('validates position input', function () {
    Sanctum::actingAs(userWithRole('hr_admin'));

    $this->postJson('/api/v1/positions', ['code' => 'P1', 'bod_level' => 5, 'org_unit_code' => 'NOPE', 'parent_position_code' => 'NOPE'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'bod_level', 'org_unit_code', 'parent_position_code'], 'error.details');
});

it('forbids positions without org.manage', function () {
    $p = Position::factory()->create();
    Sanctum::actingAs(userWithRole('manager'));

    $this->getJson('/api/v1/positions')->assertForbidden();
    $this->postJson('/api/v1/positions', [])->assertForbidden();
    $this->patchJson("/api/v1/positions/{$p->code}", ['name' => 'X'])->assertForbidden();
    $this->actingAs(userWithRole('manager'))->get('/positions')->assertForbidden();
});

it('rejects a parent position that would create a cycle', function () {
    $top = Position::factory()->create(['code' => 'TOP']);
    $mid = Position::factory()->create(['code' => 'MID', 'parent_position_id' => $top->id]);
    Position::factory()->create(['code' => 'LOW', 'parent_position_id' => $mid->id]);
    Sanctum::actingAs(userWithRole('hr_admin'));

    $this->patchJson('/api/v1/positions/TOP', ['parent_position_code' => 'LOW'])->assertUnprocessable()
        ->assertJsonValidationErrors(['parent_position_code'], 'error.details');
    $this->patchJson('/api/v1/positions/TOP', ['parent_position_code' => 'TOP'])->assertUnprocessable();
    $this->patchJson('/api/v1/positions/LOW', ['parent_position_code' => 'TOP'])->assertOk()->assertJsonPath('data.parent_position_code', 'TOP');
});

it('lists positions with active holders and filters by unit', function () {
    $p = Position::factory()->create(['code' => 'KADIV', 'org_unit_id' => $this->unit->id]);
    Position::factory()->create(['code' => 'OTHER']);
    $a = EmployeeAssignment::factory()->create(['position_id' => $p->id, 'type' => 'PLT']);
    EmployeeAssignment::factory()->create(['position_id' => $p->id, 'effective_to' => '2021-01-01']); // sudah berakhir
    Sanctum::actingAs(userWithRole('hr_admin'));

    $this->getJson('/api/v1/positions?filter[org_unit_code]=DIV')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.code', 'KADIV')
        ->assertJsonCount(1, 'data.0.holders')
        ->assertJsonPath('data.0.holders.0.employee_id', $a->employee->public_id)
        ->assertJsonPath('data.0.holders.0.type', 'PLT');
});

it('renders the web position pages and saves through the form', function () {
    $p = Position::factory()->create(['code' => 'KADIV', 'name' => 'Kepala Divisi', 'org_unit_id' => $this->unit->id]);
    $hr = userWithRole('hr_admin');

    $this->actingAs($hr)->get('/positions')->assertOk()->assertSee('Kepala Divisi')->assertSee(__('Kosong'));
    $this->actingAs($hr)->get('/positions/KADIV/edit')->assertOk();
    $this->actingAs($hr)->post('/positions', ['code' => 'STAF', 'name' => 'Staf', 'org_unit_code' => 'DIV', 'parent_position_code' => 'KADIV',
        'bod_level' => '', 'is_structural' => '', 'overtime_eligible' => ''])->assertRedirect('/positions')->assertSessionHasNoErrors();

    expect(Position::firstWhere('code', 'STAF'))->parent_position_id->toBe($p->id)->overtime_eligible->toBeTrue()->is_structural->toBeFalse();

    $this->actingAs($hr)->patch('/positions/KADIV', ['bod_level' => '2', 'overtime_eligible' => '0'])->assertRedirect('/positions');
    expect($p->fresh())->bod_level->value->toBe(2)->overtime_eligible->toBeFalse();
});
