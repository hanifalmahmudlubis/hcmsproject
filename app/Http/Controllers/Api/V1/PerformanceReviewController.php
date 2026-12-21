<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Models\PerformanceReview;
use App\Domain\Performance\Services\PerformanceService;
use App\Http\Controllers\Concerns\FindsVisibleEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Performance\AddReviewRequest;
use App\Http\Requests\Performance\FinalizeReviewRequest;
use App\Http\Requests\Performance\KpiAssessRequest;
use App\Http\Requests\Performance\KpiTargetsRequest;
use App\Http\Resources\Performance\PerformanceReviewResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Penilaian kinerja. Review di luar scope → 404; aksi yang tidak berhak → 403. */
class PerformanceReviewController extends Controller
{
    use FindsVisibleEmployee;

    public const RELATIONS = ['period', 'employee:id,public_id,full_name', 'reviewer:id,public_id,full_name'];

    public const DETAIL = [...self::RELATIONS, 'kpiItems'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['scope' => ['nullable', 'in:own,team']]);
        $user = $request->user();
        $query = PerformanceReview::query()->with(self::RELATIONS)->orderByDesc('period_id')->orderByDesc('id');
        if ($request->query('scope') === 'team') {
            abort_unless($user->can('performance.view'), 403);
            $query->whereIn('employee_id', Employee::query()->visibleTo($user)->where('employees.id', '<>', $user->employee?->id ?? 0)->select('employees.id'));
        } else {
            $query->where('employee_id', $user->employee?->id ?? 0);
        }

        return PerformanceReviewResource::collection($query->paginate(20));
    }

    /** FR-KPI-05: riwayat penilaian satu karyawan (milik sendiri atau dalam scope). */
    public function history(Request $request, string $employee): AnonymousResourceCollection
    {
        $emp = $this->findVisibleEmployee($request->user(), $employee);

        return PerformanceReviewResource::collection(
            PerformanceReview::query()->with(self::RELATIONS)->where('employee_id', $emp->id)->orderByDesc('period_id')->paginate(20)
        );
    }

    public function store(AddReviewRequest $request, PerformanceService $service): JsonResponse
    {
        Gate::authorize('create', PerformanceReview::class);
        $period = PerformancePeriod::query()->where('public_id', $request->validated('period_id'))->firstOrFail();
        $employee = $this->findVisibleEmployee($request->user(), $request->validated('employee_id'));
        $review = $service->addReview($period, $employee);

        return (new PerformanceReviewResource($review->load(self::RELATIONS)))->response()->setStatusCode(201);
    }

    public function show(PerformanceReview $review): PerformanceReviewResource
    {
        $this->visible($review);

        return new PerformanceReviewResource($review->load(self::DETAIL));
    }

    public function targets(KpiTargetsRequest $request, PerformanceReview $review, PerformanceService $service): PerformanceReviewResource
    {
        $this->visible($review);
        Gate::authorize('assess', $review);

        return $this->out($service->setTargets($review, $request->user(), $request->validated('items')));
    }

    public function selfAssess(KpiAssessRequest $request, PerformanceReview $review, PerformanceService $service): PerformanceReviewResource
    {
        $this->visible($review);
        Gate::authorize('selfAssess', $review);

        return $this->out($service->selfAssess($review, $request->user(), $request->validated('actuals')));
    }

    public function managerAssess(KpiAssessRequest $request, PerformanceReview $review, PerformanceService $service): PerformanceReviewResource
    {
        $this->visible($review);
        Gate::authorize('assess', $review);

        return $this->out($service->managerAssess($review, $request->user(), $request->validated('actuals')));
    }

    public function finalize(FinalizeReviewRequest $request, PerformanceReview $review, PerformanceService $service): PerformanceReviewResource
    {
        $this->visible($review);
        Gate::authorize('finalize', $review);

        return $this->out($service->finalize($review, $request->user(), $request->validated('final_score') === null ? null : sprintf('%.2f', $request->validated('final_score'))));
    }

    private function out(PerformanceReview $review): PerformanceReviewResource
    {
        return new PerformanceReviewResource($review->refresh()->load(self::DETAIL));
    }

    private function visible(PerformanceReview $review): void
    {
        abort_unless(request()->user()->can('view', $review), 404);
    }
}
