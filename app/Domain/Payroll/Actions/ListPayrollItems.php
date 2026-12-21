<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Actions;

use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Models\PayrollRun;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Item run terurut nomor karyawan; snapshot (besar) tidak dimuat, hanya flags-nya. */
class ListPayrollItems
{
    /** @return LengthAwarePaginator<int, PayrollItem> */
    public function handle(PayrollRun $run, bool $withLines = false, bool $anomaliesOnly = false, int $perPage = 50, bool $hideBod = false): LengthAwarePaginator
    {
        return $run->items()
            ->select(['payroll_items.id', 'payroll_items.public_id', 'payroll_items.employee_id', 'gross', 'total_deduction', 'take_home_pay', 'pph21'])
            ->selectRaw("calculation_snapshot->'meta'->'flags' as flags_json")
            ->join('employees', 'employees.id', '=', 'payroll_items.employee_id')
            ->with(['employee:id,public_id,employee_number,full_name'])
            ->when($withLines, fn ($q) => $q->with(['lines' => fn ($l) => $l->orderBy('id'), 'lines.component:id,code,name,kind']))
            ->when($anomaliesOnly, fn ($q) => $q->whereNotNull('calculation_snapshot->meta->flags'))
            ->when($hideBod, fn ($q) => $q->whereRaw("calculation_snapshot->'input'->'position'->>'bod_level' is null"))
            ->orderBy('employees.employee_number')->orderBy('payroll_items.id')
            ->paginate($perPage)->withQueryString();
    }
}
