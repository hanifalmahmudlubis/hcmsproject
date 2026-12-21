<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Employee\Models\EmployeeSalary;
use App\Domain\Organization\Models\Position;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $mgrPos = Position::factory()->structural(2)->create();
    $this->mgrUser = userWithRole('manager');
    $mgr = Employee::factory()->withUser($this->mgrUser)->create();
    EmployeeAssignment::factory()->create(['employee_id' => $mgr->id, 'position_id' => $mgrPos->id]);
    $this->stafUser = userWithRole();
    $this->staf = Employee::factory()->withUser($this->stafUser)->create();
    EmployeeAssignment::factory()->create(['employee_id' => $this->staf->id, 'position_id' => Position::factory()->reportsTo($mgrPos)->create()->id]);
    EmployeeSalary::factory()->create(['employee_id' => $this->staf->id, 'basic_salary' => 5_000_000, 'effective_from' => '2025-01-01']);

    $this->hr = userWithRole('hr_admin');
    $this->url = "/api/v1/employees/{$this->staf->public_id}/salaries";
});

it('adds salary history as a new row (bigint) with an audit log', function () {
    Sanctum::actingAs($this->hr);

    $this->postJson($this->url, ['basic_salary' => 25_000_000_000, 'effective_from' => '2026-01-01', 'reason' => 'Promosi'])
        ->assertCreated()->assertJsonPath('data.basic_salary', 25_000_000_000);

    $this->getJson($this->url)->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.effective_from', '2026-01-01')
        ->assertJsonPath('data.1.basic_salary', 5_000_000);

    $log = Activity::query()->where('event', 'employee.salary_added')->sole();
    expect($log->causer_id)->toBe($this->hr->id)->and($log->subject_id)->toBe($this->staf->id);
});

it('validates salary input', function () {
    Sanctum::actingAs($this->hr);
    $this->postJson($this->url, ['basic_salary' => -1, 'effective_from' => 'x'])->assertStatus(422)
        ->assertJsonValidationErrors(['basic_salary', 'effective_from'], 'error.details');
    $this->postJson($this->url, ['basic_salary' => 1, 'effective_from' => '2025-01-01'])->assertStatus(422)
        ->assertJsonValidationErrors(['effective_from'], 'error.details');
});

it('hides salary from managers and the employee', function () {
    foreach ([$this->mgrUser, $this->stafUser] as $user) {
        Sanctum::actingAs($user);
        $this->getJson($this->url)->assertForbidden();
        $this->postJson($this->url, ['basic_salary' => 1, 'effective_from' => '2026-01-01'])->assertForbidden();
    }

    $this->actingAs($this->mgrUser)->get(route('employees.show', $this->staf))->assertOk()
        ->assertDontSee(__('Riwayat gaji pokok'))->assertDontSee('5.000.000');
    $this->actingAs($this->hr)->get(route('employees.show', $this->staf))->assertOk()->assertSee('5.000.000');
});

it('adds salary from the web page', function () {
    $this->actingAs($this->hr)->post(route('employees.salaries.store', $this->staf), ['basic_salary' => 7_000_000, 'effective_from' => '2026-02-01'])
        ->assertRedirect(route('employees.show', $this->staf));
    expect($this->staf->salaries()->count())->toBe(2);

    $this->actingAs($this->mgrUser)->post(route('employees.salaries.store', $this->staf), ['basic_salary' => 1, 'effective_from' => '2026-03-01'])
        ->assertForbidden();
});
