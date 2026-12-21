<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Attendance\Actions\AttendanceQueries;
use App\Domain\Employee\Models\Employee;
use App\Domain\Leave\Actions\SubmitLeaveRequest;
use App\Domain\Leave\Enums\LeaveRequestStatus;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Leave\Models\LeaveType;
use App\Http\Controllers\Concerns\HandlesLeaveRequests;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\AttendanceMonthRequest;
use App\Http\Requests\CancelRequest;
use App\Http\Requests\Leave\LeaveRequestRequest;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Cuti milik sendiri, saldo, dan kalender tim (FR-LV). Aksi approver ada di inbox approval. */
class LeaveController extends Controller
{
    use HandlesLeaveRequests;

    public function index(Request $request): View
    {
        return view('leave.index', [
            'leaves' => LeaveRequest::query()->where('employee_id', $this->ownEmployee($request->user())->id)
                ->with($this->leaveRelations())->orderByDesc('start_date')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', LeaveRequest::class);

        return view('leave.create', [
            'types' => LeaveType::query()->orderBy('name')->get(),
            'balances' => $this->ownBalances($this->ownEmployee($request->user()), now(config('hcms.display_timezone'))->year),
        ]);
    }

    public function store(LeaveRequestRequest $request, SubmitLeaveRequest $submit): RedirectResponse
    {
        Gate::authorize('create', LeaveRequest::class);

        try {
            $leave = $this->submitLeave($request, $submit);
        } catch (DomainError $e) {
            return back()->withErrors($e->details ?: ['start_date' => $e->getMessage()])->withInput();
        }

        return to_route('leave-requests.show', $leave)->with('status', __('Cuti diajukan dan menunggu persetujuan.'));
    }

    public function show(Request $request, LeaveRequest $leaveRequest): View
    {
        abort_unless($request->user()->can('view', $leaveRequest), 404);

        return view('leave.show', ['leave' => $leaveRequest->load($this->leaveRelations(detail: true))]);
    }

    public function cancel(CancelRequest $request, LeaveRequest $leaveRequest, ApprovalService $approvals): RedirectResponse
    {
        abort_unless($request->user()->can('view', $leaveRequest), 404);
        Gate::authorize('cancel', $leaveRequest);

        try {
            $approvals->cancel($leaveRequest->approvalRequest, $request->user(), $request->validated('note'));
        } catch (DomainError $e) {
            return back()->withErrors(['note' => $e->getMessage()]);
        }

        return to_route('leave-requests.show', $leaveRequest)->with('status', __('Pembatalan cuti diproses.'));
    }

    public function attachment(Request $request, LeaveRequest $leaveRequest): StreamedResponse
    {
        abort_unless($request->user()->can('view', $leaveRequest), 404);
        $disk = Storage::disk(config('hcms.attendance.photo_disk'));
        abort_if($leaveRequest->attachment_path === null || ! $disk->exists($leaveRequest->attachment_path), 404);

        return $disk->response($leaveRequest->attachment_path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function balances(Request $request): View
    {
        $year = now(config('hcms.display_timezone'))->year;

        return view('leave.balances', ['year' => $year, 'balances' => $this->ownBalances($this->ownEmployee($request->user()), $year)]);
    }

    /** FR-LV-10: cuti PENDING/APPROVED tim (Employee::visibleTo) per tanggal dalam sebulan. */
    public function calendar(AttendanceMonthRequest $request): View
    {
        [$from, $to] = AttendanceQueries::monthRange($request->validated('month'));
        $leaves = LeaveRequest::query()->with(['employee:id,public_id,full_name', 'leaveType' => fn ($q) => $q->withTrashed()])
            ->whereIn('status', [LeaveRequestStatus::APPROVED, LeaveRequestStatus::PENDING])
            ->whereIn('employee_id', Employee::query()->visibleTo($request->user())->select('employees.id'))
            ->whereDate('start_date', '<=', $to)->whereDate('end_date', '>=', $from)
            ->orderBy('start_date')->get();

        $days = [];
        foreach ($from->daysUntil($to) as $day) {
            $date = $day->toDateString();
            $onDay = $leaves->filter(fn (LeaveRequest $l) => $l->start_date->toDateString() <= $date && $l->end_date->toDateString() >= $date);
            if ($onDay->isNotEmpty()) {
                $days[$date] = $onDay;
            }
        }

        return view('leave.calendar', ['month' => $from, 'days' => $days]);
    }
}
