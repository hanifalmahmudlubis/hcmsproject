<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Permission\Actions\SubmitPermissionRequest;
use App\Domain\Permission\Models\PermissionRequest;
use App\Http\Controllers\Api\V1\PermissionRequestController as Api;
use App\Http\Controllers\Concerns\ResolvesAttendanceEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelRequest;
use App\Http\Requests\Permission\PermissionRequestRequest;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Izin milik sendiri (FR-PRM). Aksi approver ada di inbox approval. */
class PermissionRequestController extends Controller
{
    use ResolvesAttendanceEmployee;

    public function index(Request $request): View
    {
        return view('permission.index', [
            'permissions' => PermissionRequest::query()->where('employee_id', $this->ownEmployee($request->user())->id)
                ->with(Api::RELATIONS)->orderByDesc('date')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', PermissionRequest::class);

        return view('permission.create', ['today' => now(config('hcms.display_timezone'))->toDateString()]);
    }

    public function store(PermissionRequestRequest $request, SubmitPermissionRequest $submit): RedirectResponse
    {
        Gate::authorize('create', PermissionRequest::class);

        try {
            $permission = $submit->handle($this->ownEmployee($request->user()), $request->user(), $request->validated());
        } catch (DomainError $e) {
            return back()->withErrors($e->details ?: ['start_time' => $e->getMessage()])->withInput();
        }

        return to_route('permission-requests.show', $permission)->with('status', __('Izin diajukan dan menunggu persetujuan.'));
    }

    public function show(Request $request, PermissionRequest $permissionRequest): View
    {
        abort_unless($request->user()->can('view', $permissionRequest), 404);

        return view('permission.show', ['permission' => $permissionRequest->load(Api::DETAIL_RELATIONS)]);
    }

    public function cancel(CancelRequest $request, PermissionRequest $permissionRequest, ApprovalService $approvals): RedirectResponse
    {
        abort_unless($request->user()->can('view', $permissionRequest), 404);
        Gate::authorize('cancel', $permissionRequest);

        try {
            $approvals->cancel($permissionRequest->approvalRequest, $request->user(), $request->validated('note'));
        } catch (DomainError $e) {
            return back()->withErrors(['note' => $e->getMessage()]);
        }

        return to_route('permission-requests.show', $permissionRequest)->with('status', __('Pembatalan izin diproses.'));
    }
}
