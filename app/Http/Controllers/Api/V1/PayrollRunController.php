<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payroll\Actions\ExportPayrollRun;
use App\Domain\Payroll\Actions\ListPayrollItems;
use App\Domain\Payroll\Actions\QueuePayrollCalculation;
use App\Domain\Payroll\Actions\SummarizePayrollRun;
use App\Domain\Payroll\Enums\PayrollRunType;
use App\Domain\Payroll\Models\PayrollPeriod;
use App\Domain\Payroll\Models\PayrollRun;
use App\Domain\Payroll\Services\PayrollRunService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\PayrollRunRequest;
use App\Http\Resources\Payroll\PayrollItemResource;
use App\Http\Resources\Payroll\PayrollRunResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Siklus run payroll (docs/05 §2, docs/08). Transisi status & aturan immutable ada di PayrollRunService. */
class PayrollRunController extends Controller
{
    public function store(PayrollRunRequest $request, PayrollRunService $service): JsonResponse
    {
        Gate::authorize('create', PayrollRun::class);
        $period = PayrollPeriod::query()->where('public_id', $request->validated('period_id'))->firstOrFail();
        $run = $service->createRun($period, PayrollRunType::from($request->validated('type') ?? 'REGULAR'), $request->user());

        return (new PayrollRunResource($run->load('period')))->response()->setStatusCode(201);
    }

    public function show(PayrollRun $run, SummarizePayrollRun $summary): PayrollRunResource
    {
        Gate::authorize('view', $run);

        return new PayrollRunResource($run->load('period'), $summary->handle($run));
    }

    /** Async (202): status run menjadi CALCULATED saat job selesai (pantau lewat GET run). */
    public function calculate(Request $request, PayrollRun $run, QueuePayrollCalculation $queue): JsonResponse
    {
        Gate::authorize('manage', $run);
        $queue->handle($run, $request->user());

        return (new PayrollRunResource($run->refresh()->load('period')))->response()->setStatusCode(202);
    }

    public function items(Request $request, PayrollRun $run, ListPayrollItems $list): AnonymousResourceCollection
    {
        Gate::authorize('view', $run);
        $request->validate(['include' => ['nullable', 'in:lines'], 'anomalies' => ['nullable', 'boolean']]);

        return PayrollItemResource::collection($list->handle($run, $request->query('include') === 'lines', $request->boolean('anomalies'), hideBod: ! $request->user()->can('payroll.lock')));
    }

    public function review(Request $request, PayrollRun $run, PayrollRunService $service): PayrollRunResource
    {
        Gate::authorize('manage', $run);

        return new PayrollRunResource($service->review($run, $request->user())->load('period'));
    }

    public function reopen(Request $request, PayrollRun $run, PayrollRunService $service): PayrollRunResource
    {
        Gate::authorize('reopen', $run);

        return new PayrollRunResource($service->reopen($run, $request->user())->load('period'));
    }

    public function lock(Request $request, PayrollRun $run, PayrollRunService $service): PayrollRunResource
    {
        Gate::authorize('lock', $run);

        return new PayrollRunResource($service->lock($run, $request->user())->load('period'));
    }

    /** LOCKED → PUBLISHED; slip PDF & notifikasi dibuat di queue. */
    public function publish(Request $request, PayrollRun $run, PayrollRunService $service): PayrollRunResource
    {
        Gate::authorize('publish', $run);

        return new PayrollRunResource($service->publish($run, $request->user())->load('period'));
    }

    public function export(Request $request, PayrollRun $run, ExportPayrollRun $export): StreamedResponse
    {
        Gate::authorize('export', $run);
        $request->validate(['format' => ['required', 'in:xlsx,bank_csv']]);

        return $export->handle($run, $request->query('format'), $request->user());
    }
}
