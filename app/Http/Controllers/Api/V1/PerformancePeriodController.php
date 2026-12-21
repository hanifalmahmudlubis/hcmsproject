<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Performance\Enums\PerformancePeriodStatus;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Services\PerformanceService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Performance\PerformancePeriodRequest;
use App\Http\Resources\Performance\PerformancePeriodResource;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Periode penilaian kinerja (HR). Hanya periode DRAFT yang boleh diubah/dihapus. */
class PerformancePeriodController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PerformancePeriod::class);

        return PerformancePeriodResource::collection(PerformancePeriod::query()->withCount('reviews')->orderByDesc('start_date')->orderByDesc('id')->paginate(20));
    }

    public function store(PerformancePeriodRequest $request): JsonResponse
    {
        Gate::authorize('create', PerformancePeriod::class);
        $period = PerformancePeriod::query()->create($request->validated() + ['status' => PerformancePeriodStatus::DRAFT]);

        return (new PerformancePeriodResource($period))->response()->setStatusCode(201);
    }

    public function update(PerformancePeriodRequest $request, PerformancePeriod $period): PerformancePeriodResource
    {
        Gate::authorize('update', $period);
        $this->assertDraft($period);
        $period->update($request->validated());

        return new PerformancePeriodResource($period);
    }

    public function destroy(PerformancePeriod $period): JsonResponse
    {
        Gate::authorize('update', $period);
        $this->assertDraft($period);
        $period->delete();

        return response()->json(null, 204);
    }

    public function open(Request $request, PerformancePeriod $period, PerformanceService $service): PerformancePeriodResource
    {
        Gate::authorize('update', $period);

        return new PerformancePeriodResource($service->openPeriod($period, $request->user())->loadCount('reviews'));
    }

    public function close(Request $request, PerformancePeriod $period, PerformanceService $service): PerformancePeriodResource
    {
        Gate::authorize('update', $period);

        return new PerformancePeriodResource($service->closePeriod($period, $request->user())->loadCount('reviews'));
    }

    private function assertDraft(PerformancePeriod $period): void
    {
        $period->status === PerformancePeriodStatus::DRAFT
            || throw DomainError::conflict('PERFORMANCE_PERIOD_STATE', __('Hanya periode Draf yang dapat diubah atau dihapus.'));
    }
}
