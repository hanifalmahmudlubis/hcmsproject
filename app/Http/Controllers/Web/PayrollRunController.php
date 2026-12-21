<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Payroll\Actions\ExportPayrollRun;
use App\Domain\Payroll\Actions\ListPayrollItems;
use App\Domain\Payroll\Actions\QueuePayrollCalculation;
use App\Domain\Payroll\Actions\SummarizePayrollRun;
use App\Domain\Payroll\Enums\PayrollRunType;
use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Models\PayrollPeriod;
use App\Domain\Payroll\Models\PayrollRun;
use App\Domain\Payroll\Services\PayrollRunService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\PayrollPeriodRequest;
use App\Http\Requests\Payroll\PayrollRunRequest;
use App\Support\Exceptions\DomainError;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Periode & run payroll (docs/10 PY1–PY2). Aturan state ada di PayrollRunService. */
class PayrollRunController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', PayrollRun::class);

        return view('payroll.runs.index', [
            'periods' => PayrollPeriod::query()->with(['runs' => fn ($q) => $q->orderBy('id')])->orderByDesc('year')->orderByDesc('month')->paginate(12),
            'periodOptions' => PayrollPeriod::query()->orderByDesc('year')->orderByDesc('month')->limit(24)->get(),
            'now' => now(config('hcms.display_timezone')),
        ]);
    }

    public function create(): RedirectResponse
    {
        return to_route('payroll.runs.index'); // form ada di halaman daftar
    }

    public function storePeriod(PayrollPeriodRequest $request, PayrollRunService $service): RedirectResponse
    {
        Gate::authorize('create', PayrollPeriod::class);

        return $this->attempt(fn () => $service->createPeriod((int) $request->validated('year'), (int) $request->validated('month')),
            __('Periode dibuat.'), 'month');
    }

    public function store(PayrollRunRequest $request, PayrollRunService $service): RedirectResponse
    {
        Gate::authorize('create', PayrollRun::class);
        $period = PayrollPeriod::query()->where('public_id', $request->validated('period_id'))->firstOrFail();

        try {
            $run = $service->createRun($period, PayrollRunType::from($request->validated('type') ?? 'REGULAR'), $request->user());
        } catch (DomainError $e) {
            return back()->withErrors(['period_id' => $e->getMessage()])->withInput();
        }

        return to_route('payroll.runs.show', $run)->with('status', __('Run dibuat. Klik Hitung untuk memulai kalkulasi.'));
    }

    public function show(Request $request, PayrollRun $run, SummarizePayrollRun $summary, ListPayrollItems $list): View
    {
        Gate::authorize('view', $run);

        return view('payroll.runs.show', [
            'run' => $run->load('period', 'lockedBy:id,name'),
            'totals' => $summary->handle($run),
            'items' => $list->handle($run, anomaliesOnly: $request->boolean('anomalies'), hideBod: ! $request->user()->can('payroll.lock')),
        ]);
    }

    public function calculate(Request $request, PayrollRun $run, QueuePayrollCalculation $queue): RedirectResponse
    {
        Gate::authorize('manage', $run);

        return $this->attempt(fn () => $queue->handle($run, $request->user()), __('Run sedang dihitung. Muat ulang halaman beberapa saat lagi.'));
    }

    public function review(Request $request, PayrollRun $run, PayrollRunService $service): RedirectResponse
    {
        Gate::authorize('manage', $run);

        return $this->attempt(fn () => $service->review($run, $request->user()), __('Run ditandai sudah direview.'));
    }

    public function reopen(Request $request, PayrollRun $run, PayrollRunService $service): RedirectResponse
    {
        Gate::authorize('reopen', $run);

        return $this->attempt(fn () => $service->reopen($run, $request->user()), __('Run dikembalikan untuk diperbaiki.'));
    }

    public function lock(Request $request, PayrollRun $run, PayrollRunService $service): RedirectResponse
    {
        Gate::authorize('lock', $run);

        return $this->attempt(fn () => $service->lock($run, $request->user()), __('Run dikunci.'));
    }

    public function publish(Request $request, PayrollRun $run, PayrollRunService $service): RedirectResponse
    {
        Gate::authorize('publish', $run);

        return $this->attempt(fn () => $service->publish($run, $request->user()), __('Run dipublikasi. Slip gaji sedang dibuat dan dikirim ke karyawan.'));
    }

    /** Rekap/transfer bank/laporan BPJS & PPh 21 (CSV). */
    public function export(Request $request, PayrollRun $run, ExportPayrollRun $export): Response
    {
        Gate::authorize('export', $run);
        $request->validate(['format' => ['required', 'in:'.implode(',', ExportPayrollRun::FORMATS)]]);

        try {
            return $export->handle($run, $request->query('format'), $request->user());
        } catch (DomainError $e) {
            return back()->withErrors(['run' => $e->getMessage()]);
        }
    }

    /** Rincian satu karyawan: komponen + input snapshot ("kenapa angkanya segini"). */
    public function item(PayrollItem $item): View
    {
        Gate::authorize('view', $item);

        return view('payroll.items.show', ['item' => $item->load(['run.period', 'employee', 'lines' => fn ($q) => $q->orderBy('id'), 'lines.component'])]);
    }

    private function attempt(Closure $action, string $success, string $errorKey = 'run'): RedirectResponse
    {
        try {
            $action();
        } catch (DomainError $e) {
            return back()->withErrors([$errorKey => $e->getMessage()])->withInput();
        }

        return back()->with('status', $success);
    }
}
