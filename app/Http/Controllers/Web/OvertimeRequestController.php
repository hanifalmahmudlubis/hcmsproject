<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Overtime\Actions\SubmitOvertimeRequest;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Http\Controllers\Api\V1\OvertimeRequestController as Api;
use App\Http\Controllers\Concerns\ResolvesAttendanceEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelRequest;
use App\Http\Requests\Overtime\OvertimeRequestRequest;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Lembur milik sendiri (FR-OT). Aksi approver ada di inbox approval. */
class OvertimeRequestController extends Controller
{
    use ResolvesAttendanceEmployee;

    public function index(Request $request): View
    {
        return view('overtime.index', [
            'overtimes' => OvertimeRequest::query()->where('employee_id', $this->ownEmployee($request->user())->id)
                ->with(Api::RELATIONS)->orderByDesc('date')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', OvertimeRequest::class);

        return view('overtime.create', ['today' => now(config('hcms.display_timezone'))->toDateString()]);
    }

    public function store(OvertimeRequestRequest $request, SubmitOvertimeRequest $submit): RedirectResponse
    {
        Gate::authorize('create', OvertimeRequest::class);

        try {
            $overtime = $submit->handle($this->ownEmployee($request->user()), $request->user(), $request->validated());
        } catch (DomainError $e) {
            return back()->withErrors($e->details ?: ['date' => $e->getMessage()])->withInput();
        }

        return to_route('overtime-requests.show', $overtime)->with('status', __('Lembur diajukan dan menunggu persetujuan.'));
    }

    public function show(Request $request, OvertimeRequest $overtimeRequest): View
    {
        abort_unless($request->user()->can('view', $overtimeRequest), 404);

        return view('overtime.show', ['overtime' => $overtimeRequest->load(Api::DETAIL_RELATIONS)]);
    }

    public function cancel(CancelRequest $request, OvertimeRequest $overtimeRequest, ApprovalService $approvals): RedirectResponse
    {
        abort_unless($request->user()->can('view', $overtimeRequest), 404);
        Gate::authorize('cancel', $overtimeRequest);

        try {
            $approvals->cancel($overtimeRequest->approvalRequest, $request->user(), $request->validated('note'));
        } catch (DomainError $e) {
            return back()->withErrors(['note' => $e->getMessage()]);
        }

        return to_route('overtime-requests.show', $overtimeRequest)->with('status', __('Pembatalan lembur diproses.'));
    }
}
