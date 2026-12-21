<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Employee\Models\FamilyMember;
use App\Domain\Organization\Models\Position;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $mgrPos = Position::factory()->structural(2)->create();
    $this->mgrUser = userWithRole('manager');
    $mgr = Employee::factory()->withUser($this->mgrUser)->create();
    EmployeeAssignment::factory()->create(['employee_id' => $mgr->id, 'position_id' => $mgrPos->id]);
    $this->stafUser = userWithRole();
    $this->staf = Employee::factory()->withUser($this->stafUser)->create();
    EmployeeAssignment::factory()->create(['employee_id' => $this->staf->id, 'position_id' => Position::factory()->reportsTo($mgrPos)->create()->id]);
    $this->member = FamilyMember::factory()->create(['employee_id' => $this->staf->id, 'name' => 'Anak Satu']);
    $this->stranger = Employee::factory()->create();
    $this->strangerMember = FamilyMember::factory()->create(['employee_id' => $this->stranger->id]);

    $this->hr = userWithRole('hr_admin');
    $this->url = "/api/v1/employees/{$this->staf->public_id}/family";
});

it('lets the employee and HR read family, not the manager', function () {
    Sanctum::actingAs($this->stafUser);
    $this->getJson($this->url)->assertOk()->assertJsonPath('data.0.id', $this->member->public_id)
        ->assertJsonMissingPath('data.0.employee_id');

    Sanctum::actingAs($this->hr);
    $this->getJson($this->url)->assertOk()->assertJsonCount(1, 'data');

    Sanctum::actingAs($this->mgrUser);
    $this->getJson($this->url)->assertForbidden();
    $this->getJson("/api/v1/employees/{$this->stranger->public_id}/family")->assertNotFound();
});

it('lets HR add and update family members', function () {
    Sanctum::actingAs($this->hr);

    $this->postJson($this->url, ['relation' => 'SPOUSE', 'name' => 'Siti', 'birth_date' => '1990-05-01', 'is_dependent' => true])
        ->assertCreated()->assertJsonPath('data.relation', 'SPOUSE');
    $this->patchJson("{$this->url}/{$this->member->public_id}", ['name' => 'Anak Pertama'])
        ->assertOk()->assertJsonPath('data.name', 'Anak Pertama')->assertJsonPath('data.relation', 'CHILD');

    expect($this->staf->familyMembers()->count())->toBe(2);
});

it('validates family input', function () {
    Sanctum::actingAs($this->hr);
    $this->postJson($this->url, ['relation' => 'COUSIN', 'birth_date' => '2999-01-01'])->assertStatus(422)
        ->assertJsonValidationErrors(['relation', 'name', 'birth_date'], 'error.details');
});

it('blocks family writes by the employee and cross-employee member IDOR', function () {
    Sanctum::actingAs($this->stafUser);
    $this->postJson($this->url, ['relation' => 'CHILD', 'name' => 'X'])->assertForbidden();

    Sanctum::actingAs($this->hr);
    // Anggota keluarga karyawan lain tidak bisa diubah lewat URL karyawan ini.
    $this->patchJson("{$this->url}/{$this->strangerMember->public_id}", ['name' => 'Hack'])->assertNotFound();
    $this->patchJson("{$this->url}/123", ['name' => 'Hack'])->assertNotFound();
    expect($this->strangerMember->fresh()->name)->not->toBe('Hack');
});

it('renders and saves the family web page', function () {
    $this->actingAs($this->stafUser)->get(route('employees.family', $this->staf))->assertOk()
        ->assertSee('Anak Satu')->assertDontSee(__('Tambah anggota keluarga'));
    $this->actingAs($this->mgrUser)->get(route('employees.family', $this->staf))->assertForbidden();

    $this->actingAs($this->hr)->get(route('employees.family', $this->staf))->assertOk()->assertSee(__('Tambah anggota keluarga'));
    $this->actingAs($this->hr)->post(route('employees.family.store', $this->staf), ['relation' => 'CHILD', 'name' => 'Anak Dua', 'is_dependent' => '1'])
        ->assertRedirect(route('employees.family', $this->staf));
    $this->actingAs($this->hr)->patch(route('employees.family.update', [$this->staf, $this->member]), ['relation' => 'CHILD', 'name' => 'Anak Satu Baru', 'is_dependent' => '0'])
        ->assertRedirect(route('employees.family', $this->staf));

    expect($this->member->fresh())->name->toBe('Anak Satu Baru')->is_dependent->toBeFalse();
});
