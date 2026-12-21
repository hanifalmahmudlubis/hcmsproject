<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Payroll\Enums\PayrollRunStatus;
use App\Domain\Payroll\Models\PayrollRun;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

/** Laporan & export payroll (docs/10): pilih run LOCKED/PUBLISHED → unduh CSV lewat payroll.runs.export. */
class PayrollReportController extends Controller
{
    public function __invoke(): View
    {
        return view('payroll.reports', [
            'runs' => PayrollRun::query()->with('period')
                ->whereIn('status', [PayrollRunStatus::LOCKED, PayrollRunStatus::PUBLISHED])
                ->join('payroll_periods as pp', 'pp.id', '=', 'payroll_runs.period_id')
                ->select('payroll_runs.*')->orderByDesc('pp.year')->orderByDesc('pp.month')->orderByDesc('payroll_runs.id')
                ->paginate(24),
        ]);
    }
}
