<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Calculators;

/** Cicilan pinjaman aktif: min(cicilan, sisa). Sisa pinjaman baru dikurangi saat run LOCKED. */
final class LoanInstallment implements ComponentCalculator
{
    public function __invoke(PayrollCalculation $calc): void
    {
        foreach ($calc->input['loans'] as $loan) {
            $amount = min((int) $loan['installment'], (int) $loan['remaining']);
            if ($amount > 0) {
                $calc->add('LOAN', $amount);
                $calc->meta['loans'][$loan['id']] = $amount;
            }
        }
    }
}
