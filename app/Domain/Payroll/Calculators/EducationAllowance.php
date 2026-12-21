<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Calculators;

/**
 * §4.4 T_DIK: hanya di bulan bayar, Σ tarif jenjang anak layak bersekolah (maks max_anak).
 * Guard 1×/tahun: input `education_paid_this_year` (annual_allowance_payments, ditulis saat LOCK).
 */
final class EducationAllowance implements ComponentCalculator
{
    public function __invoke(PayrollCalculation $calc): void
    {
        $setting = $calc->setting('allowance');
        if ((int) $calc->input['period']['month'] !== (int) $setting['education_pay_month'] || $calc->input['education_paid_this_year']) {
            return;
        }
        $students = array_filter(ChildAllowance::eligible($calc), fn ($c) => isset($setting['education_rates'][$c['education_level'] ?? '']));
        $students = array_slice(array_values($students), 0, (int) $setting['child_max']);
        $amount = array_sum(array_map(fn ($c) => (int) $setting['education_rates'][$c['education_level']], $students));
        if ($amount > 0) {
            $calc->add('T_DIK', $amount, count($students));
        }
    }
}
