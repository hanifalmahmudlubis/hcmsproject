<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Calculators;

/**
 * Menjalankan kalkulator sesuai urutan docs/05 §5 lalu menghitung total & THP (§4.9). Murni (tanpa DB).
 *
 * @return-shape array{lines: array, gross: int, total_deduction: int, take_home_pay: int, pph21: int, employer_cost: int, meta: array}
 */
final class PayrollCalculator
{
    /** @var list<class-string<ComponentCalculator>> */
    public const ORDER = [
        BasicSalary::class, PositionAllowance::class,                                      // 2. fixed + proration
        PerformanceAllowance::class, ChildAllowance::class, EducationAllowance::class, OvertimePay::class, // 3. variable
        AbsenceDeduction::class,                                                           // 4. potongan absensi
        Adjustments::class,                                                                // koreksi periode lalu
        Bpjs::class,                                                                       // 5. BPJS
        IncomeTax::class,                                                                  // 6. PPh 21
        LoanInstallment::class,                                                            // 7. potongan lain
    ];

    /** Run THR: hanya komponen THR + selisih PPh 21 (tanpa BPJS). */
    public const THR_ORDER = [ThrAllowance::class, ThrTax::class];

    /** @param array<string, mixed> $input */
    public function calculate(array $input): PayrollCalculation
    {
        $calc = new PayrollCalculation($input);
        foreach (($input['run_type'] ?? 'REGULAR') === 'THR' ? self::THR_ORDER : self::ORDER as $class) {
            (new $class)($calc);
        }

        $sum = fn (string $kind) => array_sum(array_map(fn ($code) => $calc->amount($code), $calc->codesOfKind($kind)));
        $calc->meta['totals'] = [
            'gross' => $gross = $sum('EARNING'),
            'total_deduction' => $deduction = $sum('DEDUCTION'),
            'take_home_pay' => $thp = $gross - $deduction,
            'employer_cost' => $sum('EMPLOYER'),
        ];
        if ($thp < 0) {
            $calc->meta['flags'][] = 'NEGATIVE_THP';
        }

        return $calc;
    }
}
