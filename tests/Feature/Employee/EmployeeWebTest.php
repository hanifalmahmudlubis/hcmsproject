<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Models\Position;

beforeEach(function () {
    $mgrPos = Position::factory()->structural(2)->create();
    $this->otherPos = Position::factory()->structural(2)->create();

    $this->mgrUser = userWithRole('manager');
    $this->mgr = Employee::factory()->withUser($this->mgrUser)->create(['full_name' => 'Manajer Satu']);
    EmployeeAssignment::factory()->create(['employee_id' => $this->mgr->id, 'position_id' => $mgrPos->id]);
    $this->stafUser = userWithRole();
    $this->staf = Employee::factory()->withUser($this->stafUser)->create([
        'full_name' => 'Staf Bawahan', 'nik_ktp_enc' => '3201010101010009', 'nik_ktp_hash' => Employee::hashNik('3201010101010009'),
    ]);
    EmployeeAssignment::factory()->create(['employee_id' => $this->staf->id, 'position_id' => Position::factory()->reportsTo($mgrPos)->create()->id]);
    $this->other = Employee::factory()->create(['full_name' => 'Orang Lain']);
    EmployeeAssignment::factory()->create(['employee_id' => $this->other->id, 'position_id' => $this->otherPos->id]);

    $this->hr = userWithRole('hr_admin');
});

it('lists employees in scope for a manager, all for HR, and forbids plain employees', function () {
    $this->actingAs($this->mgrUser)->get(route('employees.index'))->assertOk()
        ->assertSee('Staf Bawahan')->assertDontSee('Orang Lain')->assertDontSee('3201010101010009');
    $this->actingAs($this->hr)->get(route('employees.index', ['filter' => ['search' => 'orang']]))->assertOk()
        ->assertSee('Orang Lain')->assertDontSee('Staf Bawahan');
    $this->actingAs($this->stafUser)->get(route('employees.index'))->assertForbidden();
});

it('shows detail with masking and 404 outside scope', function () {
    $this->actingAs($this->stafUser)->get(route('employees.show', $this->staf))->assertOk()
        ->assertSee('****0009')->assertDontSee('3201010101010009')->assertSee('Manajer Satu');
    $this->actingAs($this->stafUser)->get(route('employees.show', $this->mgr))->assertNotFound();

    $this->actingAs($this->mgrUser)->get(route('employees.show', $this->staf))->assertOk()->assertSee('****0009');
    $this->actingAs($this->mgrUser)->get(route('employees.show', $this->other))->assertNotFound();

    $this->actingAs($this->hr)->get(route('employees.show', $this->staf))->assertOk()->assertSee('3201010101010009');
});

it('creates an employee from the web form', function () {
    $this->actingAs($this->hr)->get(route('employees.create'))->assertOk();
    $this->actingAs($this->mgrUser)->get(route('employees.create'))->assertForbidden();

    $res = $this->actingAs($this->hr)->post(route('employees.store'), [
        'employee_number' => '90000002', 'full_name' => 'Karyawan Baru', 'employment_type' => 'CONTRACT',
        'join_date' => '2026-01-05', 'ptkp_status' => 'K/1', 'nik_ktp' => '3201010101010002',
    ]);
    $emp = Employee::query()->where('employee_number', '90000002')->sole();
    $res->assertRedirect(route('employees.show', $emp));
    expect($emp->nik_ktp_enc)->toBe('3201010101010002')->and($emp->status->value)->toBe('ACTIVE');

    $this->actingAs($this->hr)->post(route('employees.store'), ['full_name' => ''])->assertSessionHasErrors(['employee_number', 'full_name', 'join_date']);
});

it('edits and deactivates an employee', function () {
    userWithRole('super_admin'); // sistem selalu punya super admin aktif (user karyawan ikut dinonaktifkan)
    $this->actingAs($this->hr)->get(route('employees.edit', $this->staf))->assertOk()->assertSee('Staf Bawahan');
    $this->actingAs($this->mgrUser)->get(route('employees.edit', $this->staf))->assertForbidden();
    $this->actingAs($this->mgrUser)->patch(route('employees.update', $this->staf), ['full_name' => 'X'])->assertForbidden();

    $this->actingAs($this->hr)->patch(route('employees.update', $this->staf), ['status' => 'TERMINATED', 'end_date' => '2026-12-31'])
        ->assertRedirect(route('employees.show', $this->staf));
    expect($this->staf->fresh()->status->value)->toBe('TERMINATED')->and($this->staf->fresh()->trashed())->toBeFalse();
});

it('shows assignment conflicts as form errors on the web', function () {
    $this->actingAs($this->hr)->from(route('employees.show', $this->staf))
        ->post(route('employees.assignments.store', $this->staf), ['position' => $this->otherPos->code, 'effective_from' => '2026-03-01'])
        ->assertRedirect(route('employees.show', $this->staf))->assertSessionHasErrors('position');

    $this->actingAs($this->mgrUser)->post(route('employees.assignments.store', $this->staf), ['position' => $this->otherPos->code, 'effective_from' => '2026-03-01'])
        ->assertForbidden();
});

it('shows the team page with subordinates only', function () {
    $this->actingAs($this->mgrUser)->get(route('team.index'))->assertOk()
        ->assertSee('Staf Bawahan')->assertDontSee('Orang Lain')->assertDontSee('Manajer Satu');
    $this->actingAs($this->stafUser)->get(route('team.index'))->assertForbidden();
});
