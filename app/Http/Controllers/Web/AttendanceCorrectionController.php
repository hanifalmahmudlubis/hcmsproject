<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Attendance\Actions\SubmitAttendanceCorrection;
use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Models\AttendanceCorrection;
use App\Http\Controllers\Concerns\ResolvesAttendanceEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\AttendanceCorrectionRequest;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Koreksi absen milik sendiri (FR-ATT-08). Aksi approver ada di inbox approval. */
class AttendanceCorrectionController extends Controller
{
    use ResolvesAttendanceEmployee;

    public function index(Request $request): View
    {
        $employee = $this->ownEmployee($request->user());

        return view('attendance.corrections.index', [
            'corrections' => AttendanceCorrection::query()->where('employee_id', $employee->id)
                ->with('approvalRequest')->orderByDesc('date')->orderByDesc('id')->paginate(20),
            'tz' => Attendance::timezoneFor($employee),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', AttendanceCorrection::class);
        $employee = $this->ownEmployee($request->user());

        return view('attendance.corrections.create', [
            'today' => now(Attendance::timezoneFor($employee))->toDateString(),
            'date' => $request->query('date'),
        ]);
    }

    public function store(AttendanceCorrectionRequest $request, SubmitAttendanceCorrection $submit): RedirectResponse
    {
        Gate::authorize('create', AttendanceCorrection::class);

        try {
            $submit->handle($this->ownEmployee($request->user()), $request->user(), $request->validated());
        } catch (DomainError $e) {
            return back()->withErrors($e->details ?: ['date' => $e->getMessage()])->withInput();
        }

        return to_route('attendance-corrections.index')->with('status', __('Koreksi absen diajukan dan menunggu persetujuan.'));
    }
}
