<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Employee\Models\Employee;
use App\Domain\Overtime\Actions\SubmitOvertimeRequest;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Http\Controllers\Concerns\ResolvesAttendanceEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelRequest;
use App\Http\Requests\Overtime\OvertimeRequestRequest;
use App\Http\Resources\Overtime\OvertimeRequestResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Lembur (docs/08 §3, FR-OT). Pengajuan di luar scope → 404. */
class OvertimeRequestController extends Controller
{
    use ResolvesAttendanceEmployee;

    public const RELATIONS = ['employee:id,public_id,full_name', 'approvalRequest.currentApprover:id,name'];

    public const DETAIL_RELATIONS = [...self::RELATIONS, 'approvalRequest.actions.actor:id,name', 'approvalRequest.actions.onBehalfOf:id,name'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['scope' => ['nullable', 'in:own,team']]);
        $user = $request->user();
        $query = OvertimeRequest::query()->with(self::RELATIONS)->orderByDesc('date')->orderByDesc('id');
        $request->query('scope') === 'team'
            ? $query->whereIn('employee_id', Employee::query()->visibleTo($user)->select('employees.id'))
            : $query->where('employee_id', $this->ownEmployee($user)->id);

        return OvertimeRequestResource::collection($query->paginate(20));
    }

    public function store(OvertimeRequestRequest $request, SubmitOvertimeRequest $submit): JsonResponse
    {
        Gate::authorize('create', OvertimeRequest::class);
        $overtime = $submit->handle($this->ownEmployee($request->user()), $request->user(), $request->validated());

        return (new OvertimeRequestResource($overtime->load(self::RELATIONS)))->response()->setStatusCode(201);
    }

    public function show(Request $request, OvertimeRequest $overtimeRequest): OvertimeRequestResource
    {
        abort_unless($request->user()->can('view', $overtimeRequest), 404);

        return new OvertimeRequestResource($overtimeRequest->load(self::DETAIL_RELATIONS));
    }

    public function cancel(CancelRequest $request, OvertimeRequest $overtimeRequest, ApprovalService $approvals): OvertimeRequestResource
    {
        abort_unless($request->user()->can('view', $overtimeRequest), 404);
        Gate::authorize('cancel', $overtimeRequest);
        $approvals->cancel($overtimeRequest->approvalRequest, $request->user(), $request->validated('note'));

        return new OvertimeRequestResource($overtimeRequest->refresh()->load(self::DETAIL_RELATIONS));
    }
}
