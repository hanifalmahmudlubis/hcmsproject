<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Employee\Models\Employee;
use App\Domain\Permission\Actions\SubmitPermissionRequest;
use App\Domain\Permission\Models\PermissionRequest;
use App\Http\Controllers\Concerns\ResolvesAttendanceEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelRequest;
use App\Http\Requests\Permission\PermissionRequestRequest;
use App\Http\Resources\Permission\PermissionRequestResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Izin (docs/08 §3, FR-PRM). Pengajuan di luar scope → 404. */
class PermissionRequestController extends Controller
{
    use ResolvesAttendanceEmployee;

    public const RELATIONS = ['employee:id,public_id,full_name', 'approvalRequest.currentApprover:id,name'];

    public const DETAIL_RELATIONS = [...self::RELATIONS, 'approvalRequest.actions.actor:id,name', 'approvalRequest.actions.onBehalfOf:id,name'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['scope' => ['nullable', 'in:own,team']]);
        $user = $request->user();
        $query = PermissionRequest::query()->with(self::RELATIONS)->orderByDesc('date')->orderByDesc('id');
        $request->query('scope') === 'team'
            ? $query->whereIn('employee_id', Employee::query()->visibleTo($user)->select('employees.id'))
            : $query->where('employee_id', $this->ownEmployee($user)->id);

        return PermissionRequestResource::collection($query->paginate(20));
    }

    public function store(PermissionRequestRequest $request, SubmitPermissionRequest $submit): JsonResponse
    {
        Gate::authorize('create', PermissionRequest::class);
        $permission = $submit->handle($this->ownEmployee($request->user()), $request->user(), $request->validated());

        return (new PermissionRequestResource($permission->load(self::RELATIONS)))->response()->setStatusCode(201);
    }

    public function show(Request $request, PermissionRequest $permissionRequest): PermissionRequestResource
    {
        abort_unless($request->user()->can('view', $permissionRequest), 404);

        return new PermissionRequestResource($permissionRequest->load(self::DETAIL_RELATIONS));
    }

    public function cancel(CancelRequest $request, PermissionRequest $permissionRequest, ApprovalService $approvals): PermissionRequestResource
    {
        abort_unless($request->user()->can('view', $permissionRequest), 404);
        Gate::authorize('cancel', $permissionRequest);
        $approvals->cancel($permissionRequest->approvalRequest, $request->user(), $request->validated('note'));

        return new PermissionRequestResource($permissionRequest->refresh()->load(self::DETAIL_RELATIONS));
    }
}
