<?php

use App\Domain\Attendance\Models\Attendance;
use App\Domain\Employee\Models\Employee;

it('counts today attendance only for employees in the viewer scope, and hides it from staff', function () {
    $hr = userWithRole('hr_admin');
    [$present, $absent] = Employee::factory()->count(2)->create(['status' => 'ACTIVE'])->all();
    Employee::factory()->create(['status' => 'TERMINATED']);
    Attendance::factory()->create(['employee_id' => $present->id, 'status' => 'TELAT', 'date' => now(config('hcms.display_timezone'))->toDateString()]);

    $team = $this->actingAs($hr)->get('/dashboard')->assertOk()->assertSee(__('Kehadiran hari ini'))->viewData('team');
    expect($team)->toBe(['total' => 2, 'counts' => ['TELAT' => 1], 'missing' => 1]);

    $manager = userWithRole('manager'); // tanpa bawahan → tidak melihat siapa pun
    expect($this->actingAs($manager)->get('/dashboard')->viewData('team')['total'])->toBe(0);

    $this->actingAs(userWithRole())->get('/dashboard')->assertOk()->assertDontSee(__('Kehadiran hari ini'))->assertDontSee(__('Payroll terakhir'));
});
