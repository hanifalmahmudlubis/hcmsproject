<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Models\Position;
use App\Domain\Organization\Services\SupervisorResolver;

/** Rantai: Dirut(0) → Direktur(0) → GM(1) → Manager(2) → Asman(3) → Kasi(4) → Staf. */
beforeEach(function () {
    $this->resolver = app(SupervisorResolver::class);
    $this->pos = [];
    $parent = null;
    foreach (['dirut' => 0, 'dir' => 0, 'gm' => 1, 'mgr' => 2, 'asman' => 3, 'kasi' => 4] as $key => $level) {
        $parent = $this->pos[$key] = Position::factory()->structural($level)
            ->state(['parent_position_id' => $parent?->id])->create();
    }
    $this->pos['staf'] = Position::factory()->create(['parent_position_id' => $parent->id]);

    $this->assign = fn (string $key, string $type = 'DEFINITIF', bool $primary = true, ?Employee $e = null, string $from = '2020-01-01', ?string $to = null) => EmployeeAssignment::factory()->create([
        'employee_id' => ($e ??= Employee::factory()->create())->id,
        'position_id' => $this->pos[$key]->id, 'type' => $type, 'is_primary' => $primary,
        'effective_from' => $from, 'effective_to' => $to,
    ])->employee;
});

it('returns the holder of the parent position', function () {
    $kasi = ($this->assign)('kasi');
    $staf = ($this->assign)('staf');

    expect($this->resolver->atasanLangsung($staf)->is($kasi))->toBeTrue();
});

it('climbs past an empty position', function () {
    $asman = ($this->assign)('asman');
    $staf = ($this->assign)('staf');

    expect($this->resolver->atasanLangsung($staf)->is($asman))->toBeTrue();
});

it('uses a PLT holder when there is no definitive holder', function () {
    $plt = ($this->assign)('kasi', 'PLT', false);
    $staf = ($this->assign)('staf');

    expect($this->resolver->atasanLangsung($staf)->is($plt))->toBeTrue();
});

it('prefers the definitive holder over a PLT', function () {
    ($this->assign)('kasi', 'PLT', false);
    $definitif = ($this->assign)('kasi');
    $staf = ($this->assign)('staf');

    expect($this->resolver->atasanLangsung($staf)->is($definitif))->toBeTrue();
});

it('skips itself when the employee is PLT of its own superior position', function () {
    $asman = ($this->assign)('asman');
    $kasi = ($this->assign)('kasi');
    ($this->assign)('asman', 'PLT', false, $kasi, '2020-01-01'); // Kasi rangkap Plt Asman, Asman definitif masih ada
    $asman->assignments()->update(['effective_to' => '2020-06-30']); // Asman definitif pensiun

    expect($this->resolver->atasanLangsung($kasi, '2021-01-01'))->toBeNull()
        ->and($this->resolver->atasanLangsung($kasi, '2020-03-01')->is($asman))->toBeTrue();

    $mgr = ($this->assign)('mgr');
    expect($this->resolver->atasanLangsung($kasi, '2021-01-01')->is($mgr))->toBeTrue();
});

it('uses the primary position for employees with two positions', function () {
    $kasi = ($this->assign)('kasi');
    $mgr = ($this->assign)('mgr');
    $staf = ($this->assign)('staf');
    ($this->assign)('gm', 'DEFINITIF', false, $staf); // jabatan kedua (non-primary)

    expect($this->resolver->atasanLangsung($staf)->is($kasi))->toBeTrue()
        ->and($this->resolver->primaryPosition($staf)->is($this->pos['staf']))->toBeTrue()
        ->and($mgr)->not->toBeNull();
});

it('returns null at the top of the hierarchy', function () {
    $dirut = ($this->assign)('dirut');
    $dir = ($this->assign)('dir');

    expect($this->resolver->atasanLangsung($dirut))->toBeNull()
        ->and($this->resolver->atasanLangsung($dir)->is($dirut))->toBeTrue();
});

it('honours supervisor override first', function () {
    ($this->assign)('kasi');
    $override = Employee::factory()->create();
    $staf = ($this->assign)('staf');
    $staf->update(['supervisor_override_id' => $override->id]);

    expect($this->resolver->atasanLangsung($staf)->is($override))->toBeTrue();
});

it('ignores inactive holders and respects effective dates', function () {
    $oldKasi = ($this->assign)('kasi', 'DEFINITIF', true, null, '2020-01-01', '2024-12-31');
    $newKasi = ($this->assign)('kasi', 'DEFINITIF', true, null, '2025-01-01');
    $asman = ($this->assign)('asman');
    $staf = ($this->assign)('staf');

    expect($this->resolver->atasanLangsung($staf, '2024-06-01')->is($oldKasi))->toBeTrue()
        ->and($this->resolver->atasanLangsung($staf, '2025-06-01')->is($newKasi))->toBeTrue();

    $newKasi->update(['status' => 'INACTIVE']);
    expect($this->resolver->atasanLangsung($staf, '2025-06-01')->is($asman))->toBeTrue();
});

it('finds the holder at a given BOD level, climbing when empty', function () {
    $gm = ($this->assign)('gm');
    $dir = ($this->assign)('dir');
    $staf = ($this->assign)('staf');

    expect($this->resolver->atasanPadaLevel($staf, 1)->is($gm))->toBeTrue()
        ->and($this->resolver->atasanPadaLevel($staf, 2)->is($gm))->toBeTrue() // Manager kosong → naik
        ->and($this->resolver->atasanPadaLevel($staf, 0)->is($dir))->toBeTrue();
});

it('returns null when the employee has no active position', function () {
    expect($this->resolver->atasanLangsung(Employee::factory()->create()))->toBeNull();
});

it('does not loop forever on a cyclic position tree', function () {
    $a = Position::factory()->create();
    $b = Position::factory()->create(['parent_position_id' => $a->id]);
    $a->update(['parent_position_id' => $b->id]);
    $e = EmployeeAssignment::factory()->create(['position_id' => $a->id])->employee;

    expect($this->resolver->atasanLangsung($e))->toBeNull();
});
