<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Calculators;

use App\Support\Money;

/** §4.6 Iuran BPJS karyawan (potongan) & perusahaan (employer cost) dari upah tetap, dengan batas upah Kes & JP. */
final class Bpjs implements ComponentCalculator
{
    public function __invoke(PayrollCalculation $calc): void
    {
        $s = $calc->setting('bpjs');
        $wage = $calc->fixedWage();
        $kes = min($wage, (int) $s['kes_wage_cap']);
        $jp = min($wage, (int) $s['jp_wage_cap']);
        $calc->meta['bpjs_base'] = ['wage' => $wage, 'kes' => $kes, 'jp' => $jp];

        foreach ([
            'BPJS_KES_E' => [$kes, $s['kes_employee']], 'BPJS_KES_C' => [$kes, $s['kes_employer']],
            'JHT_E' => [$wage, $s['jht_employee']], 'JHT_C' => [$wage, $s['jht_employer']],
            'JP_E' => [$jp, $s['jp_employee']], 'JP_C' => [$jp, $s['jp_employer']],
            'JKK_C' => [$wage, $s['jkk_employer']], 'JKM_C' => [$wage, $s['jkm_employer']],
        ] as $code => [$base, $rate]) {
            $amount = Money::percent($base, $rate);
            if ($amount > 0) {
                $calc->add($code, $amount, $rate.'%');
            }
        }
    }
}
