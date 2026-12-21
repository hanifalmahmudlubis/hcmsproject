<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\BusinessTrip\Actions\CancelBusinessTrip;
use App\Domain\BusinessTrip\Actions\RealizeBusinessTrip;
use App\Domain\BusinessTrip\Actions\SaveBusinessTrip;
use App\Domain\BusinessTrip\Actions\SubmitBusinessTrip;
use App\Domain\BusinessTrip\Enums\BusinessTripCostCategory;
use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Domain\Employee\Models\Employee;
use App\Http\Controllers\Concerns\ResolvesAttendanceEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\BusinessTrip\BusinessTripRequest;
use App\Http\Requests\BusinessTrip\RealizationRequest;
use App\Http\Requests\CancelRequest;
use App\Http\Resources\BusinessTrip\BusinessTripResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Perjalanan dinas (docs/08, FR-BT). Dinas di luar scope → 404. */
class BusinessTripController extends Controller
{
    use ResolvesAttendanceEmployee;

    public const RELATIONS = ['employee:id,public_id,full_name', 'approvalRequest.currentApprover:id,name'];

    public const DETAIL_RELATIONS = [...self::RELATIONS, 'participants:employees.id,employees.public_id,employees.full_name', 'costs',
        'approvalRequest.actions.actor:id,name', 'approvalRequest.actions.onBehalfOf:id,name'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['scope' => ['nullable', 'in:own,team']]);
        $user = $request->user();
        $query = BusinessTrip::query()->with(self::RELATIONS)->orderByDesc('depart_date')->orderByDesc('id');
        if ($request->query('scope') === 'team') {
            $query->where('status', '!=', 'DRAFT')->whereIn('requester_id', Employee::query()->visibleTo($user)->select('employees.id'));
        } else {
            $own = $this->ownEmployee($user)->id;
            $query->where(fn ($q) => $q->where('requester_id', $own)
                ->orWhere(fn ($m) => $m->where('status', '!=', 'DRAFT')->whereHas('participants', fn ($p) => $p->whereKey($own))));
        }

        return BusinessTripResource::collection($query->paginate(20));
    }

    public function store(BusinessTripRequest $request, SaveBusinessTrip $save): JsonResponse
    {
        Gate::authorize('create', BusinessTrip::class);
        $trip = $save->handle($this->ownEmployee($request->user()), $request->validated());

        return (new BusinessTripResource($trip->load(self::DETAIL_RELATIONS)))->response()->setStatusCode(201);
    }

    public function show(Request $request, BusinessTrip $businessTrip): BusinessTripResource
    {
        abort_unless($request->user()->can('view', $businessTrip), 404);

        return new BusinessTripResource($businessTrip->load(self::DETAIL_RELATIONS));
    }

    public function update(BusinessTripRequest $request, BusinessTrip $businessTrip, SaveBusinessTrip $save): BusinessTripResource
    {
        abort_unless($request->user()->can('view', $businessTrip), 404);
        Gate::authorize('update', $businessTrip);
        $trip = $save->handle($this->ownEmployee($request->user()), $request->validated(), $businessTrip);

        return new BusinessTripResource($trip->load(self::DETAIL_RELATIONS));
    }

    public function submit(Request $request, BusinessTrip $businessTrip, SubmitBusinessTrip $submit): BusinessTripResource
    {
        abort_unless($request->user()->can('view', $businessTrip), 404);
        Gate::authorize('submit', $businessTrip);

        return new BusinessTripResource($submit->handle($businessTrip, $request->user())->load(self::DETAIL_RELATIONS));
    }

    public function realization(RealizationRequest $request, BusinessTrip $businessTrip, RealizeBusinessTrip $realize): BusinessTripResource
    {
        abort_unless($request->user()->can('view', $businessTrip), 404);
        Gate::authorize('realize', $businessTrip);

        return new BusinessTripResource($realize->handle($businessTrip, $request->user(), $request->actuals())->load(self::DETAIL_RELATIONS));
    }

    public function cancel(CancelRequest $request, BusinessTrip $businessTrip, CancelBusinessTrip $cancel): BusinessTripResource
    {
        abort_unless($request->user()->can('view', $businessTrip), 404);
        Gate::authorize('cancel', $businessTrip);

        return new BusinessTripResource($cancel->handle($businessTrip, $request->user(), $request->validated('note'))->load(self::DETAIL_RELATIONS));
    }

    /** Bukti biaya dari disk private; hanya yang boleh melihat dinas (selain itu 404). Dipakai juga oleh route web. */
    public function receipt(Request $request, BusinessTrip $businessTrip, string $category): StreamedResponse
    {
        abort_unless($request->user()->can('view', $businessTrip), 404);
        $cost = $businessTrip->costs()->where('category', BusinessTripCostCategory::tryFrom($category)?->value)->first();
        $disk = Storage::disk(config('hcms.attendance.photo_disk'));
        abort_if($cost?->receipt_path === null || ! $disk->exists($cost->receipt_path), 404);

        return $disk->response($cost->receipt_path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
