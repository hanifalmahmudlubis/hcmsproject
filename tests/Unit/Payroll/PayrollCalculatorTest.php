<?php

use App\Domain\Payroll\Calculators\PayrollCalculator;

/**
 * Angka di komentar = hitungan manual (docs/05 §7). Tarif = nilai seed PayrollSettingSeeder (TODO(verify) di sana).
 * Basis: gaji 10.000.000, staf (tanpa T_JAB), tukin 4.000.000 BAIK, TK/0 (TER A), 22/22 hari kerja, Januari.
 */
function payrollInput(array $over = []): array
{
    $ter = [[0, 5_400_000, '0'], [12_500_001, 13_750_000, '5'], [13_750_001, 15_100_000, '6']];
    $components = [];
    foreach (['BASIC', 'T_JAB', 'T_KIN', 'T_ANAK', 'T_DIK', 'OT', 'ADJ', 'THR'] as $c) {
        $components[$c] = ['kind' => 'EARNING', 'is_taxable' => true];
    }
    foreach (['BPJS_KES_E', 'JHT_E', 'JP_E', 'PPH21', 'LOAN'] as $c) {
        $components[$c] = ['kind' => 'DEDUCTION', 'is_taxable' => false];
    }
    $components['ABSENCE'] = ['kind' => 'DEDUCTION', 'is_taxable' => true];
    foreach (['BPJS_KES_C', 'JHT_C', 'JP_C', 'JKK_C', 'JKM_C'] as $c) {
        $components[$c] = ['kind' => 'EMPLOYER', 'is_taxable' => false];
    }

    return array_replace_recursive([
        'period' => ['year' => 2026, 'month' => 1, 'start' => '2026-01-01', 'end' => '2026-01-31'],
        'basic_salary' => 10_000_000,
        'workdays' => ['period' => 22, 'active' => 22],
        'position' => ['bod_level' => null, 'is_structural' => false, 'overtime_eligible' => true],
        'tukin_base' => 4_000_000, 'kpi_category' => null, 'alpha_days' => 0,
        'children' => [], 'education_paid_this_year' => false, 'overtime' => [], 'adjustments' => [], 'loans' => [],
        'final_period' => false, 'ytd' => ['bruto' => 0, 'pph21' => 0, 'pension' => 0],
        'components' => $components,
        'overtime_rules' => ['WORKDAY' => [[1, 1, '1.5'], [2, 24, '2']], 'REST_DAY' => [[1, 8, '2'], [9, 9, '3'], [10, 12, '4']]],
        'tax_tables' => ['ter_category' => 'A', 'ter' => $ter, 'ptkp' => 54_000_000,
            'progressive' => [[0, 60_000_000, '5'], [60_000_001, 250_000_000, '15'], [250_000_001, 500_000_000, '25'], [500_000_001, 5_000_000_000, '30'], [5_000_000_001, null, '35']]],
        'settings' => [
            'bpjs' => ['kes_employee' => '1', 'kes_employer' => '4', 'kes_wage_cap' => 12_000_000, 'jht_employee' => '2', 'jht_employer' => '3.7',
                'jp_employee' => '1', 'jp_employer' => '2', 'jp_wage_cap' => 10_547_400, 'jkk_employer' => '0.24', 'jkm_employer' => '0.3'],
            'allowance' => ['position_by_bod_level' => ['4' => 2_000_000], 'child_rate' => 250_000, 'child_max' => 3, 'child_age_limit' => 21, 'child_student_age_limit' => 25,
                'education_rates' => ['SD' => 1_000_000, 'SMP' => 1_500_000, 'SMA' => 2_000_000, 'D3' => 3_000_000, 'S1' => 3_500_000], 'education_pay_month' => 7],
            'tukin' => ['performance_factors' => ['ISTIMEWA' => '1.2', 'BAIK' => '1', 'CUKUP' => '0.8', 'KURANG' => '0.5'], 'default_category' => 'BAIK', 'absence_cut_percent_per_alpha' => '5'],
            'overtime' => ['hourly_divisor' => 173, 'rounding_minutes' => 30],
            'tax' => ['position_cost_percent' => '5', 'position_cost_annual_max' => 6_000_000, 'employer_taxable' => ['JKK_C', 'JKM_C', 'BPJS_KES_C']],
        ],
    ], $over);
}

function child(string $birth, ?string $edu = null, array $over = []): array
{
    return $over + ['birth_date' => $birth, 'education_level' => $edu, 'is_dependent' => true, 'is_married' => false, 'is_working' => false];
}

function calc(array $over = [])
{
    return (new PayrollCalculator)->calculate(payrollInput($over));
}

it('computes the base case end to end', function () {
    $c = calc();
    // BPJS: Kes 100.000/400.000, JHT 200.000/370.000, JP 100.000/200.000, JKK 24.000, JKM 30.000
    // Bruto pajak = 14.000.000 + 24.000 + 30.000 + 400.000 = 14.454.000 → TER A 6% = 867.240
    // THP = 14.000.000 − (100.000 + 200.000 + 100.000 + 867.240) = 12.732.760
    expect(array_map(fn ($l) => $l['amount'], $c->lines))->toMatchArray([
        'BASIC' => 10_000_000, 'T_KIN' => 4_000_000, 'BPJS_KES_E' => 100_000, 'BPJS_KES_C' => 400_000, 'JHT_E' => 200_000, 'JHT_C' => 370_000,
        'JP_E' => 100_000, 'JP_C' => 200_000, 'JKK_C' => 24_000, 'JKM_C' => 30_000, 'PPH21' => 867_240,
    ])->and($c->meta['tax']['bruto'])->toBe(14_454_000)
        ->and($c->meta['totals'])->toBe(['gross' => 14_000_000, 'total_deduction' => 1_267_240, 'take_home_pay' => 12_732_760, 'employer_cost' => 1_024_000]);
});

it('prorates BASIC for a mid-month joiner', function () {
    expect(calc(['workdays' => ['active' => 12]])->amount('BASIC'))->toBe(5_454_545); // 10.000.000 × 12/22 = 5.454.545,45
});

it('caps T_ANAK at max children and skips ineligible ones', function () {
    $c = calc(['children' => [child('2010-01-01'), child('2012-01-01'), child('2014-01-01'), child('2016-01-01'),
        child('2000-01-01'), child('2018-01-01', null, ['is_married' => true])]]);

    expect($c->amount('T_ANAK'))->toBe(750_000); // 4 layak (usia 26 & menikah gugur), maks 3 × 250.000
});

it('pays T_DIK only in July, max 3 children (eldest first), and never twice a year', function () {
    $kids = ['children' => [child('2003-06-01', 'S1'), child('2009-01-01', 'SMA'), child('2012-01-01', 'SMP'), child('2016-01-01', 'SD')]];

    expect(calc($kids)->amount('T_DIK'))->toBe(0)
        ->and(calc($kids + ['period' => ['month' => 7, 'end' => '2026-07-31']])->amount('T_DIK'))->toBe(7_000_000) // 3,5 jt + 2 jt + 1,5 jt
        ->and(calc($kids + ['period' => ['month' => 7, 'end' => '2026-07-31'], 'education_paid_this_year' => true])->amount('T_DIK'))->toBe(0);
});

it('pays 3h workday overtime as 1.5h + 2h + 2h of hourly wage', function () {
    // 5,5 × 10.000.000 / 173 = 317.919,07
    expect(calc(['overtime' => [['date' => '2026-01-05', 'minutes' => 195, 'day_type' => 'WORKDAY']]])->amount('OT'))->toBe(317_919); // 3j15m → dibulatkan 3j
});

it('pays rest-day overtime with the 2/3/4 multipliers', function () {
    // 8×2 + 1×3 + 1×4 = 23 × 10.000.000 / 173 = 1.329.479,77
    expect(calc(['overtime' => [['date' => '2026-01-10', 'minutes' => 600, 'day_type' => 'REST_DAY']]])->amount('OT'))->toBe(1_329_480);
});

it('pays no overtime to non-eligible positions', function () {
    expect(calc(['position' => ['overtime_eligible' => false], 'overtime' => [['date' => '2026-01-05', 'minutes' => 120, 'day_type' => 'WORKDAY']]])->amount('OT'))->toBe(0);
});

it('uses the BPJS wage caps above the limit', function () {
    $c = calc(['basic_salary' => 20_000_000]);
    expect($c->amount('BPJS_KES_E'))->toBe(120_000)->and($c->amount('JP_E'))->toBe(105_474)->and($c->amount('JHT_E'))->toBe(400_000);
});

it('deducts alpha days from pay and tukin factor', function () {
    $c = calc(['alpha_days' => 2]);
    // ABSENCE = 10.000.000 × 2/22 = 909.090,9 → 909.091; T_KIN = 4.000.000 × 0,9 = 3.600.000
    // Bruto = 13.600.000 − 909.091 + 454.000 = 13.144.909 → TER A 5% = 657.245
    expect($c->amount('ABSENCE'))->toBe(909_091)->and($c->amount('T_KIN'))->toBe(3_600_000)->and($c->amount('PPH21'))->toBe(657_245);
});

it('adds T_JAB for structural positions and includes it in the fixed wage', function () {
    $c = calc(['position' => ['bod_level' => 4, 'is_structural' => true]]);
    expect($c->amount('T_JAB'))->toBe(2_000_000)->and($c->meta['bpjs_base']['wage'])->toBe(12_000_000);
});

it('computes December PPh 21 as annual tax minus Jan–Nov', function () {
    $c = calc(['period' => ['month' => 12, 'end' => '2026-12-31'], 'final_period' => true,
        'ytd' => ['bruto' => 158_994_000, 'pph21' => 9_539_640, 'pension' => 3_300_000]]);
    // Bruto setahun 173.448.000 − biaya jabatan 6.000.000 − iuran 3.600.000 = 163.848.000; PKP = 109.848.000
    // Pasal 17: 3.000.000 + 49.848.000 × 15% (7.477.200) = 10.477.200 → Desember = 10.477.200 − 9.539.640 = 937.560
    expect($c->amount('PPH21'))->toBe(937_560)->and($c->meta['tax']['pkp'])->toBe(109_848_000);
});

it('flags overpaid December tax and negative THP', function () {
    $c = calc(['final_period' => true, 'ytd' => ['bruto' => 0, 'pph21' => 5_000_000, 'pension' => 0],
        'loans' => [['id' => 1, 'installment' => 20_000_000, 'remaining' => 20_000_000]]]);

    expect($c->amount('PPH21'))->toBeLessThan(0)->and($c->meta['flags'])->toContain('PPH21_OVERPAID', 'NEGATIVE_THP');
});

it('applies signed adjustments and caps loan installments at the remaining balance', function () {
    $c = calc(['adjustments' => [['component' => 'ADJ', 'amount' => -250_000], ['component' => 'BASIC', 'amount' => 100_000]],
        'loans' => [['id' => 7, 'installment' => 1_000_000, 'remaining' => 400_000]]]);

    expect($c->amount('ADJ'))->toBe(-250_000)->and($c->amount('BASIC'))->toBe(10_100_000)
        ->and($c->amount('LOAN'))->toBe(400_000)->and($c->meta['loans'])->toBe([7 => 400_000]);
});

// THR (FR-PAY-10): upah tetap 10.000.000; reguler periode bruto 12.600.000 (TER 5% = 630.000). TER 7% untuk 15.100.001+.
function thrInput(int $months): array
{
    return payrollInput(['run_type' => 'THR', 'thr' => ['months' => $months, 'regular' => ['bruto' => 12_600_000, 'pph21' => 630_000]],
        'tax_tables' => ['ter' => [3 => [15_100_001, 100_000_000, '7']]]]);
}

it('pays THR proportionally under 12 months: 6 bln = 5.000.000, PPh = 7% × 17.600.000 − 630.000', function () {
    $calc = (new PayrollCalculator)->calculate(thrInput(6));

    expect($calc->amount('THR'))->toBe(5_000_000)
        ->and($calc->amount('PPH21'))->toBe(602_000)
        ->and(array_keys($calc->lines))->toBe(['THR', 'PPH21'])
        ->and($calc->meta['tax']['bruto'])->toBe(5_000_000)
        ->and($calc->meta['totals'])->toMatchArray(['gross' => 5_000_000, 'total_deduction' => 602_000, 'take_home_pay' => 4_398_000]);
});

it('pays one full fixed wage (incl. T_JAB) from 12 months', function () {
    $calc = (new PayrollCalculator)->calculate(thrInput(30));
    expect($calc->amount('THR'))->toBe(10_000_000)->and($calc->amount('PPH21'))->toBe(952_000); // 7% × 22.600.000 − 630.000

    $jab = (new PayrollCalculator)->calculate(array_replace_recursive(thrInput(12), ['position' => ['bod_level' => 4, 'is_structural' => true]]));
    expect($jab->amount('THR'))->toBe(12_000_000); // 10.000.000 + T_JAB 2.000.000
});

it('creates no THR under 1 month of service', function () {
    $calc = (new PayrollCalculator)->calculate(thrInput(0));
    expect($calc->lines)->toBe([])->and($calc->meta['totals']['gross'])->toBe(0);
});
