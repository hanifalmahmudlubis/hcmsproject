<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Enums\PerformancePeriodStatus;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Models\PerformanceReview;
use App\Domain\Performance\Services\PerformanceService;
use App\Http\Controllers\Api\V1\PerformanceReviewController as Api;
use App\Http\Controllers\Concerns\FindsVisibleEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Performance\FinalizeReviewRequest;
use App\Http\Requests\Performance\KpiAssessRequest;
use App\Http\Requests\Performance\KpiTargetsRequest;
use App\Http\Requests\Performance\PerformancePeriodRequest;
use App\Support\Exceptions\DomainError;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Halaman kinerja: penilaian saya, tim, periode (HR), detail, riwayat (FR-KPI). */
class PerformanceController extends Controller
{
    use FindsVisibleEmployee;

    public function reviews(Request $request): View
    {
        return view('performance.reviews', ['title' => __('Penilaian Kinerja Saya'), 'showEmployee' => false,
            'reviews' => PerformanceReview::query()->with(Api::RELATIONS)->where('employee_id', $request->user()->employee?->id ?? 0)->orderByDesc('period_id')->paginate(20)]);
    }

    public function team(Request $request): View
    {
        $user = $request->user();

        return view('performance.reviews', ['title' => __('Penilaian Kinerja Tim'), 'showEmployee' => true,
            'reviews' => PerformanceReview::query()->with(Api::RELATIONS)
                ->whereIn('employee_id', Employee::query()->visibleTo($user)->where('employees.id', '<>', $user->employee?->id ?? 0)->select('employees.id'))
                ->orderByDesc('period_id')->orderBy('status')->paginate(20)]);
    }

    public function history(Request $request, string $employee): View
    {
        $emp = $this->findVisibleEmployee($request->user(), $employee);

        return view('performance.reviews', ['title' => __('Riwayat Penilaian :name', ['name' => $emp->full_name]), 'showEmployee' => false,
            'reviews' => PerformanceReview::query()->with(Api::RELATIONS)->where('employee_id', $emp->id)->orderByDesc('period_id')->paginate(20)]);
    }

    public function show(Request $request, PerformanceReview $review): View
    {
        abort_unless($request->user()->can('view', $review), 404);
        $user = $request->user();
        $review->load(Api::DETAIL);
        $showAll = $review->status->value === 'FINAL' || $user->can('assess', $review) || $user->can('finalize', $review);

        return view('performance.show', ['review' => $review, 'items' => $review->kpiItems->sortBy('id')->values(), 'showAll' => $showAll,
            'canAssess' => $user->can('assess', $review), 'canSelf' => $user->can('selfAssess', $review), 'canFinalize' => $user->can('finalize', $review)]);
    }

    public function periods(): View
    {
        Gate::authorize('viewAny', PerformancePeriod::class);

        return view('performance.periods', ['periods' => PerformancePeriod::query()->withCount('reviews')->orderByDesc('start_date')->paginate(20)]);
    }

    public function storePeriod(PerformancePeriodRequest $request): RedirectResponse
    {
        Gate::authorize('create', PerformancePeriod::class);
        PerformancePeriod::query()->create($request->validated() + ['status' => PerformancePeriodStatus::DRAFT]);

        return to_route('performance.periods.index')->with('status', __('Periode dibuat.'));
    }

    public function openPeriod(Request $request, PerformancePeriod $period, PerformanceService $service): RedirectResponse
    {
        Gate::authorize('update', $period);

        return $this->attempt(fn () => $service->openPeriod($period, $request->user()), to_route('performance.periods.index'), __('Periode dibuka; penilaian dibuat untuk karyawan aktif.'));
    }

    public function closePeriod(Request $request, PerformancePeriod $period, PerformanceService $service): RedirectResponse
    {
        Gate::authorize('update', $period);

        return $this->attempt(fn () => $service->closePeriod($period, $request->user()), to_route('performance.periods.index'), __('Periode ditutup.'));
    }

    public function targets(KpiTargetsRequest $request, PerformanceReview $review, PerformanceService $service): RedirectResponse
    {
        $this->authorizeReview($request, $review, 'assess');

        return $this->attempt(fn () => $service->setTargets($review, $request->user(), $request->validated('items')), to_route('performance.reviews.show', $review), __('Target KPI ditetapkan.'), 'items');
    }

    public function selfAssess(KpiAssessRequest $request, PerformanceReview $review, PerformanceService $service): RedirectResponse
    {
        $this->authorizeReview($request, $review, 'selfAssess');

        return $this->attempt(fn () => $service->selfAssess($review, $request->user(), $request->validated('actuals')), to_route('performance.reviews.show', $review), __('Self-assessment dikirim.'), 'actuals');
    }

    public function managerAssess(KpiAssessRequest $request, PerformanceReview $review, PerformanceService $service): RedirectResponse
    {
        $this->authorizeReview($request, $review, 'assess');

        return $this->attempt(fn () => $service->managerAssess($review, $request->user(), $request->validated('actuals')), to_route('performance.reviews.show', $review), __('Penilaian atasan dikirim.'), 'actuals');
    }

    public function finalize(FinalizeReviewRequest $request, PerformanceReview $review, PerformanceService $service): RedirectResponse
    {
        $this->authorizeReview($request, $review, 'finalize');
        $score = $request->validated('final_score');

        return $this->attempt(fn () => $service->finalize($review, $request->user(), $score === null ? null : sprintf('%.2f', $score)), to_route('performance.reviews.show', $review), __('Penilaian difinalisasi.'), 'final_score');
    }

    private function authorizeReview(Request $request, PerformanceReview $review, string $ability): void
    {
        abort_unless($request->user()->can('view', $review), 404);
        Gate::authorize($ability, $review);
    }

    private function attempt(Closure $action, RedirectResponse $to, string $ok, string $errorField = 'status'): RedirectResponse
    {
        try {
            $action();
        } catch (DomainError $e) {
            return back()->withErrors([$errorField => $e->getMessage()])->withInput();
        }

        return $to->with('status', $ok);
    }
}
