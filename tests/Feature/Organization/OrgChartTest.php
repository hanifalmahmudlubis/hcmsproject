<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Organization\Models\Position;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->dir = OrgUnit::factory()->create(['code' => 'DIR', 'name' => 'Direktorat']);
    $this->div = OrgUnit::factory()->create(['code' => 'DIV', 'name' => 'Divisi', 'parent_id' => $this->dir->id]);
    $this->dirut = Position::factory()->structural(0)->create(['name' => 'Direktur Utama', 'org_unit_id' => $this->dir->id]);
    $this->kadiv = Position::factory()->structural(1)->create(['name' => 'Kepala Divisi', 'org_unit_id' => $this->div->id, 'parent_position_id' => $this->dirut->id]);
    $this->staf = Position::factory()->create(['name' => 'Staf Divisi', 'org_unit_id' => $this->div->id, 'parent_position_id' => $this->kadiv->id]);

    EmployeeAssignment::factory()->for(Employee::factory()->state(['full_name' => 'Budi Definitif']))->create(['position_id' => $this->dirut->id]);
    EmployeeAssignment::factory()->for(Employee::factory()->state(['full_name' => 'Sari Pelaksana']))->create(['position_id' => $this->kadiv->id, 'type' => 'PLT']);
    EmployeeAssignment::factory()->for(Employee::factory()->state(['full_name' => 'Nonaktif', 'status' => 'INACTIVE']))->create(['position_id' => $this->staf->id]);
});

it('shows the chart of the root unit with holders and vacant positions', function () {
    $this->actingAs(userWithRole('manager'))->get('/org-chart')->assertOk()
        ->assertSeeInOrder(['Direktur Utama', 'Budi Definitif', 'DEFINITIF', 'Kepala Divisi', 'Sari Pelaksana', 'PLT', 'Staf Divisi', __('Kosong')])
        ->assertDontSee('Nonaktif</span>', false);
});

it('shows the chart of a chosen unit starting at its own top position', function () {
    $this->actingAs(userWithRole('manager'))->get('/org-chart?unit=DIV')->assertOk()
        ->assertSee('Kepala Divisi')->assertDontSee('Direktur Utama');
});

it('forbids the chart without org.view', function () {
    $this->actingAs(userWithRole())->get('/org-chart')->assertForbidden();
});

it('renders the chart with a constant number of queries', function () {
    $user = userWithRole('manager');
    $count = function () use ($user) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($user)->get('/org-chart')->assertOk();

        return count(DB::getQueryLog());
    };
    $count(); // pemanasan cache permission
    $before = $count();

    foreach (range(1, 20) as $i) {
        EmployeeAssignment::factory()->create(['position_id' => Position::factory()->create(['org_unit_id' => $this->div->id, 'parent_position_id' => $this->kadiv->id])->id]);
    }

    expect($count())->toBe($before);
});
