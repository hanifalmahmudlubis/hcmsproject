<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Actions;

use App\Domain\Payroll\Models\PayrollRun;

/** Total agregat run untuk ringkasan & dialog kunci. Anomali = item ber-flag (NEGATIVE_THP, NO_SALARY, PPH21_OVERPAID). */
class SummarizePayrollRun
{
    /** @return array{employees: int, gross: int, total_deduction: int, take_home_pay: int, pph21: int, anomalies: int} */
    public function handle(PayrollRun $run): array
    {
        $row = $run->items()->toBase()->selectRaw('count(*) as employees, coalesce(sum(gross), 0) as gross, coalesce(sum(total_deduction), 0) as total_deduction,
            coalesce(sum(take_home_pay), 0) as take_home_pay, coalesce(sum(pph21), 0) as pph21')->first();

        return array_map('intval', (array) $row) + [
            // flags hanya ditulis bila ada isinya (lihat kalkulator).
            'anomalies' => $run->items()->whereNotNull('calculation_snapshot->meta->flags')->count(),
        ];
    }
}
