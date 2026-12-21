<?php

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Employee\Models\EmployeeSalary;
use App\Domain\Organization\Models\Grade;
use App\Domain\Organization\Models\Position;
use App\Domain\Payroll\Enums\PayrollRunStatus;
use App\Domain\Payroll\Enums\PayrollRunType;
use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Models\PayrollRun;
use App\Domain\Payroll\Services\PayrollRunService;
use Database\Seeders\PayrollComponentSeeder;
use Database\Seeders\PayrollSettingSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

/** Tahap 8A: publish → slip PDF (signed URL), export, laporan. Basis = kasus dasar PayrollRunTest (THP 12.732.760). */
beforeEach(function () {
    Storage::fake('local');
    $this->seed([PayrollComponentSeeder::class, PayrollSettingSeeder::class]);
    $this->service = app(PayrollRunService::class);
    $this->officer = userWithRole('payroll_officer');
    $this->approver = userWithRole('payroll_approver');
    $this->owner = userWithRole();
    $this->emp = Employee::factory()->create(['user_id' => $this->owner->id, 'join_date' => '2020-01-01', 'ptkp_status' => 'TK/0',
        'work_schedule_id' => null, 'bank_name' => 'Bank Contoh', 'bank_account_enc' => '0012345678']);
    EmployeeSalary::factory()->create(['employee_id' => $this->emp->id, 'basic_salary' => 10_000_000, 'effective_from' => '2020-01-01']);
    $pos = Position::factory()->create(['grade_id' => Grade::factory()->create(['tukin_base_amount' => 4_000_000])->id]);
    EmployeeAssignment::factory()->create(['employee_id' => $this->emp->id, 'position_id' => $pos->id, 'effective_from' => '2020-01-01']);
    $this->run = $this->service->createRun($this->service->createPeriod(2026, 1), PayrollRunType::REGULAR, $this->officer);
    $this->csv = fn (string $content, string $d = ';') => array_map(fn ($l) => str_getcsv($l, $d, '"', ''),
        array_values(array_filter(explode("\n", str_replace("\xEF\xBB\xBF", '', $content)))));
    $this->locked = function (): PayrollRun {
        $run = $this->service->calculate($this->run, $this->officer);

        return $this->service->lock($this->service->review($run, $this->officer), $this->approver);
    };
});

it('E2E #5: calculate → review → lock → publish → owner downloads the payslip through a signed URL', function () {
    Sanctum::actingAs($this->officer);
    $this->postJson("/api/v1/payroll/runs/{$this->run->public_id}/calculate")->assertStatus(202);
    $this->postJson("/api/v1/payroll/runs/{$this->run->public_id}/review")->assertOk();
    Sanctum::actingAs($this->approver);
    $this->postJson("/api/v1/payroll/runs/{$this->run->public_id}/lock")->assertOk();
    $this->postJson("/api/v1/payroll/runs/{$this->run->public_id}/publish")->assertOk()->assertJsonPath('data.status', 'PUBLISHED');

    $item = PayrollItem::query()->where('employee_id', $this->emp->id)->sole();
    expect($item->payslip_path)->toBe("payslips/2026/01/{$item->public_id}.pdf")
        ->and(Storage::disk('local')->get($item->payslip_path))->toStartWith('%PDF')
        ->and($this->owner->notifications()->sole()->data)->toMatchArray(['kind' => 'payslip', 'payslip_id' => $item->public_id])
        ->and(Activity::query()->where('event', 'payroll.run_published')->count())->toBe(1);

    Sanctum::actingAs($this->owner);
    $this->getJson('/api/v1/payslips')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $item->public_id)->assertJsonPath('data.0.take_home_pay', 12_732_760);
    $url = $this->getJson("/api/v1/payslips/{$item->public_id}/download")->assertOk()->json('data.url');

    $this->actingAs($this->owner)->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs($this->owner)->get(route('payslips.show', $item))->assertOk()->assertSee('Rp 12.732.760');
    $this->actingAs($this->owner)->get(route('payslips.index'))->assertOk()->assertSee('Januari 2026');

    // TC-SEC-01: karyawan lain → 404, termasuk bila memegang URL bertanda tangan milik orang lain.
    $other = userWithRole();
    Sanctum::actingAs($other);
    $this->getJson('/api/v1/payslips')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/payslips/{$item->public_id}/download")->assertNotFound();
    $this->actingAs($other)->get($url)->assertNotFound();
    $this->actingAs($other)->get(route('payslips.show', $item))->assertNotFound();

    // Tanpa tanda tangan / kedaluwarsa → 403.
    $this->actingAs($this->owner)->get(route('payslips.download', $item))->assertForbidden();
    $this->travel(6)->minutes();
    $this->actingAs($this->owner)->get($url)->assertForbidden();
});

it('hides payslips of runs that are not yet published (404)', function () {
    ($this->locked)();
    $item = PayrollItem::query()->sole();
    Sanctum::actingAs($this->owner);
    $this->getJson('/api/v1/payslips')->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/payslips/{$item->public_id}/download")->assertNotFound();
    $signed = URL::temporarySignedRoute('payslips.download', now()->addMinutes(5), ['payslip' => $item->public_id]);
    $this->actingAs($this->owner)->get($signed)->assertNotFound();
});

it('generates the PDF synchronously when the queued file is missing', function () {
    $this->service->publish(($this->locked)(), $this->approver);
    $item = PayrollItem::query()->sole();
    Storage::disk('local')->delete($item->payslip_path);

    $signed = URL::temporarySignedRoute('payslips.download', now()->addMinutes(5), ['payslip' => $item->public_id]);
    $this->actingAs($this->owner)->get($signed)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(Storage::disk('local')->exists($item->payslip_path))->toBeTrue();
    // Petugas payroll (payroll.view) boleh mengunduh slip karyawan.
    $this->actingAs($this->approver)->get($signed)->assertOk();
});

it('publishes only LOCKED runs (409) and refuses negative THP (422)', function () {
    Sanctum::actingAs($this->approver);
    $this->postJson("/api/v1/payroll/runs/{$this->run->public_id}/publish")->assertStatus(409)->assertJsonPath('error.code', 'PAYROLL_RUN_INVALID_STATE');

    $run = ($this->locked)();
    PayrollItem::query()->update(['take_home_pay' => -1]);
    $this->postJson("/api/v1/payroll/runs/{$run->public_id}/publish")->assertStatus(422)->assertJsonPath('error.code', 'PAYROLL_NEGATIVE_THP');
    PayrollItem::query()->update(['take_home_pay' => 12_732_760]);

    $this->postJson("/api/v1/payroll/runs/{$run->public_id}/publish")->assertOk();
    $this->postJson("/api/v1/payroll/runs/{$run->public_id}/publish")->assertStatus(409)->assertJsonPath('error.code', 'PAYROLL_RUN_LOCKED');

    Sanctum::actingAs($this->officer); // officer tidak punya payroll.publish
    $this->postJson("/api/v1/payroll/runs/{$run->public_id}/publish")->assertForbidden();
});

it('publishes from the run page', function () {
    $run = ($this->locked)();
    $this->actingAs($this->approver)->get(route('payroll.runs.show', $run))->assertOk()->assertSee(__('Publikasikan slip gaji'));
    $this->post(route('payroll.runs.publish', $run))->assertRedirect()->assertSessionHasNoErrors();
    expect($run->refresh()->status)->toBe(PayrollRunStatus::PUBLISHED);
});

it('exports xlsx (CSV BOM ;) and bank_csv with the decrypted account, audited', function () {
    $run = ($this->locked)();
    Sanctum::actingAs($this->approver);

    $xlsx = $this->get("/api/v1/payroll/runs/{$run->public_id}/export?format=xlsx")->assertOk()->streamedContent();
    expect($xlsx)->toStartWith("\xEF\xBB\xBF")
        ->and(($this->csv)($xlsx)[1])->toBe([$this->emp->employee_number, $this->emp->full_name, '14000000', '1267240', '867240', '12732760']);

    $bank = $this->get("/api/v1/payroll/runs/{$run->public_id}/export?format=bank_csv")->assertOk()->streamedContent();
    expect(($this->csv)($bank, ',')[1])->toBe([$this->emp->employee_number, $this->emp->full_name, 'Bank Contoh', '0012345678', '12732760']);

    expect(Activity::query()->where('event', 'payroll.run_exported')->pluck('properties')->map(fn ($p) => $p['format'])->all())->toBe(['xlsx', 'bank_csv']);

    $this->getJson("/api/v1/payroll/runs/{$run->public_id}/export?format=pdf")->assertStatus(422);
    Sanctum::actingAs(userWithRole());
    $this->getJson("/api/v1/payroll/runs/{$run->public_id}/export?format=xlsx")->assertForbidden();
});

it('refuses exporting a run that is not locked (409)', function () {
    Sanctum::actingAs($this->approver);
    $this->getJson("/api/v1/payroll/runs/{$this->run->public_id}/export?format=xlsx")->assertStatus(409)->assertJsonPath('error.code', 'PAYROLL_RUN_NOT_LOCKED');
});

it('downloads BPJS and PPh 21 reports with the item numbers', function () {
    $run = ($this->locked)();
    $item = PayrollItem::query()->with('lines.component')->sole();
    $amount = fn (string $code) => (int) $item->lines->first(fn ($l) => $l->component->code === $code)?->amount;
    $base = $item->calculation_snapshot['meta']['bpjs_base'];
    $tax = $item->calculation_snapshot['meta']['tax'];

    $this->actingAs($this->officer)->get(route('payroll.reports.index'))->assertOk()->assertSee('Januari 2026');
    $this->actingAs(userWithRole())->get(route('payroll.reports.index'))->assertForbidden();

    $bpjs = $this->actingAs($this->officer)->get(route('payroll.runs.export', [$run, 'format' => 'bpjs']))->assertOk()->streamedContent();
    expect(($this->csv)($bpjs)[1])->toBe(array_map('strval', [$this->emp->employee_number, $this->emp->full_name, $base['wage'], $base['kes'], $base['jp'],
        $amount('BPJS_KES_E'), $amount('BPJS_KES_C'), $amount('JHT_E'), $amount('JHT_C'), $amount('JP_E'), $amount('JP_C'), $amount('JKK_C'), $amount('JKM_C')]));
    expect($amount('JKK_C'))->toBe(24_000);

    $pph = $this->get(route('payroll.runs.export', [$run, 'format' => 'pph21']))->assertOk()->streamedContent();
    expect(($this->csv)($pph)[1])->toBe(array_map('strval', [$this->emp->employee_number, $this->emp->full_name, $tax['bruto'], 'TER', 'A', $tax['ter_rate'], 867_240]));

    $this->get(route('payroll.runs.export', [$run, 'format' => 'nope']))->assertSessionHasErrors('format');
    $this->actingAs(userWithRole())->get(route('payroll.runs.export', [$run, 'format' => 'bpjs']))->assertForbidden();
});

it('neutralizes spreadsheet formulas in exported text cells', function () {
    $this->emp->update(['full_name' => '=HYPERLINK("http://x")']);
    $run = ($this->locked)();
    Sanctum::actingAs($this->officer);

    $rows = ($this->csv)($this->get("/api/v1/payroll/runs/{$run->public_id}/export?format=xlsx")->streamedContent());
    expect($rows[1][1])->toBe('\'=HYPERLINK("http://x")');
});
