<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payroll\Models\PayrollPeriod;
use App\Domain\Payroll\Services\PayrollRunService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\PayrollPeriodRequest;
use App\Http\Resources\Payroll\PayrollPeriodResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Periode payroll (docs/08 §Payroll), payroll.manage. */
class PayrollPeriodController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PayrollPeriod::class);

        return PayrollPeriodResource::collection(PayrollPeriod::query()->with('runs')
            ->orderByDesc('year')->orderByDesc('month')->paginate(24));
    }

    public function store(PayrollPeriodRequest $request, PayrollRunService $service): JsonResponse
    {
        Gate::authorize('create', PayrollPeriod::class);
        $period = $service->createPeriod((int) $request->validated('year'), (int) $request->validated('month'));

        return (new PayrollPeriodResource($period->load('runs')))->response()->setStatusCode(201);
    }
}
