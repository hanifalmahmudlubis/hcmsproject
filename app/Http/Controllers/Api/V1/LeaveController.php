<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Employee\Models\Employee;
use App\Domain\Leave\Actions\SubmitLeaveRequest;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Leave\Models\LeaveType;
use App\Http\Controllers\Concerns\HandlesLeaveRequests;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelRequest;
use App\Http\Requests\Leave\LeaveRequestRequest;
use App\Http\Resources\Leave\LeaveBalanceResource;
use App\Http\Resources\Leave\LeaveRequestResource;
use App\Http\Resources\Leave\LeaveTypeResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Cuti (docs/08 §3, FR-LV). Pengajuan di luar scope → 404. */
class LeaveController extends Controller
{
    use HandlesLeaveRequests;

    public function types(): AnonymousResourceCollection
    {
        return LeaveTypeResource::collection(LeaveType::query()->orderBy('name')->get());
    }

    public function balances(Request $request): AnonymousResourceCollection
    {
        $year = (int) ($request->validate(['year' => ['nullable', 'integer', 'min:2000', 'max:2100']])['year'] ?? now(config('hcms.display_timezone'))->year);

        return LeaveBalanceResource::collection($this->ownBalances($this->ownEmployee($request->user()), $year));
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['scope' => ['nullable', 'in:own,team']]);
        $user = $request->user();
        $query = LeaveRequest::query()->with($this->leaveRelations())->orderByDesc('start_date')->orderByDesc('id');
        $request->query('scope') === 'team'
            ? $query->whereIn('employee_id', Employee::query()->visibleTo($user)->select('employees.id'))
            : $query->where('employee_id', $this->ownEmployee($user)->id);

        return LeaveRequestResource::collection($query->paginate(20));
    }

    public function store(LeaveRequestRequest $request, SubmitLeaveRequest $submit): JsonResponse
    {
        Gate::authorize('create', LeaveRequest::class);
        $leave = $this->submitLeave($request, $submit);

        return (new LeaveRequestResource($leave->load($this->leaveRelations())))->response()->setStatusCode(201);
    }

    public function show(Request $request, LeaveRequest $leaveRequest): LeaveRequestResource
    {
        abort_unless($request->user()->can('view', $leaveRequest), 404);

        return new LeaveRequestResource($leaveRequest->load($this->leaveRelations(detail: true)));
    }

    public function cancel(CancelRequest $request, LeaveRequest $leaveRequest, ApprovalService $approvals): LeaveRequestResource
    {
        abort_unless($request->user()->can('view', $leaveRequest), 404);
        Gate::authorize('cancel', $leaveRequest);
        $approvals->cancel($leaveRequest->approvalRequest, $request->user(), $request->validated('note'));

        return new LeaveRequestResource($leaveRequest->refresh()->load($this->leaveRelations(detail: true)));
    }
}
