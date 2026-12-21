<?php

use App\Domain\Payroll\Enums\PayrollRunStatus;
use App\Domain\Payroll\Models\AnnualAllowancePayment;
use App\Domain\Payroll\Models\EmployeeLoan;
use App\Domain\Payroll\Models\OvertimeRule;
use App\Domain\Payroll\Models\PayrollAdjustment;
use App\Domain\Payroll\Models\PayrollComponent;
use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Models\PayrollItemLine;
use App\Domain\Payroll\Models\PayrollSetting;
use App\Domain\Payroll\Models\PtkpAmount;
use App\Domain\Payroll\Models\TaxProgressiveRate;
use App\Domain\Payroll\Models\TaxTerRate;
use Database\Seeders\PayrollComponentSeeder;
use Illuminate\Database\QueryException;
use Laravel\Sanctum\Sanctum;

// Tahap 8 (slip & laporan) masih stub; halaman lain diuji di PayrollWebTest.
dataset('payroll pages', [
    ['/payroll/reports', 'payroll_approver'],
]);

it('shows payroll admin pages to the right role', function (string $uri, string $role) {
    $this->actingAs(userWithRole($role))->get($uri)->assertOk();
})->with('payroll pages');

it('forbids payroll admin pages for a plain employee', function (string $uri) {
    $this->actingAs(userWithRole())->get($uri)->assertForbidden();
})->with('payroll pages');

it('keeps super admin out of payroll (separation of duties)', function () {
    $this->actingAs(userWithRole('super_admin'))->get(route('payroll.runs.index'))->assertForbidden();
});

it('shows own payslip pages to any employee', function (string $uri) {
    $this->actingAs(userWithRole())->get($uri)->assertOk();
})->with(['/payslips', '/payslips/abc']);

// Publish/export = Tahap 8 (masih 501); endpoint lain diuji di PayrollApiTest.
dataset('payroll api', [
    ['post', '/payroll/runs/abc/publish', 'payroll_approver'],
    ['get', '/payroll/runs/abc/export', 'payroll_approver'],
]);

it('returns 501 for authorized payroll api stubs', function (string $method, string $uri, string $role) {
    Sanctum::actingAs(userWithRole($role));
    $this->json($method, '/api/v1'.$uri)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with('payroll api');

it('forbids payroll api stubs without permission', function (string $method, string $uri) {
    Sanctum::actingAs(userWithRole('super_admin'));
    $this->json($method, '/api/v1'.$uri)->assertForbidden();
})->with('payroll api');

it('returns 501 for own payslip api stubs', function (string $uri) {
    Sanctum::actingAs(userWithRole());
    $this->getJson('/api/v1'.$uri)->assertStatus(501)->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
})->with(['/payslips', '/payslips/abc/download']);

it('creates every payroll model via factories', function () {
    foreach ([PayrollComponent::class, PayrollSetting::class, TaxTerRate::class, TaxProgressiveRate::class, PtkpAmount::class,
        OvertimeRule::class, PayrollItemLine::class, PayrollAdjustment::class, AnnualAllowancePayment::class, EmployeeLoan::class] as $model) {
        expect($model::factory()->create()->exists)->toBeTrue();
    }
});

it('guards the education allowance to once per year at the database', function () {
    $payment = AnnualAllowancePayment::factory()->create();

    expect(fn () => AnnualAllowancePayment::factory()->create($payment->only('employee_id', 'year', 'component_id')))
        ->toThrow(QueryException::class);
});

it('seeds payroll components idempotently without rates', function () {
    (new PayrollComponentSeeder)->run();
    (new PayrollComponentSeeder)->run();

    expect(PayrollComponent::count())->toBe(18)
        ->and(PayrollComponent::where('code', 'T_DIK')->exists())->toBeTrue();
});

it('lets an employee see only their own published payslip', function () {
    $owner = userWithRole();
    $item = PayrollItem::factory()->create();
    $item->employee->update(['user_id' => $owner->id]);
    $item->refresh();

    expect($owner->can('view', $item))->toBeFalse(); // run masih DRAFT

    $item->run->update(['status' => PayrollRunStatus::PUBLISHED]);
    $item->refresh();

    expect($owner->can('view', $item))->toBeTrue()
        ->and(userWithRole()->can('view', $item))->toBeFalse()
        ->and(userWithRole('super_admin')->can('view', $item))->toBeFalse();
});
