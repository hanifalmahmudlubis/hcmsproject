<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Attendance\Actions\AttendanceQueries;
use App\Domain\Attendance\Actions\RecordAttendance;
use App\Domain\Attendance\Enums\AttendanceSource;
use App\Domain\Attendance\Models\Attendance;
use App\Http\Controllers\Concerns\ResolvesAttendanceEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\AttendanceMonthRequest;
use App\Http\Requests\Attendance\RecordAttendanceRequest;
use App\Http\Resources\Attendance\AttendanceResource;
use App\Http\Resources\Attendance\AttendanceSummaryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Attendance API — docs/08 §3. Waktu absen = jam server; data karyawan lain lewat visibleTo (404 di luar scope). */
class AttendanceController extends Controller
{
    use ResolvesAttendanceEmployee;

    public function checkIn(RecordAttendanceRequest $request, RecordAttendance $record): JsonResponse
    {
        Gate::authorize('create', Attendance::class);
        $attendance = $record->checkIn($this->ownEmployee($request->user()), $request->attendanceInput(), AttendanceSource::API);

        return (new AttendanceResource($attendance->load('workLocation')))->response()->setStatusCode(201);
    }

    public function checkOut(RecordAttendanceRequest $request, RecordAttendance $record): AttendanceResource
    {
        Gate::authorize('create', Attendance::class);

        return new AttendanceResource($record->checkOut($this->ownEmployee($request->user()), $request->attendanceInput())->load('workLocation'));
    }

    public function today(Request $request, AttendanceQueries $queries): JsonResponse
    {
        $employee = $this->ownEmployee($request->user());
        $attendance = $queries->today($employee);

        return response()->json([
            'data' => $attendance ? (new AttendanceResource($attendance))->resolve($request) : null,
            'meta' => ['server_time' => now(Attendance::timezoneFor($employee))->toIso8601String()],
        ]);
    }

    public function index(AttendanceMonthRequest $request, AttendanceQueries $queries): AnonymousResourceCollection
    {
        $employee = $this->attendanceEmployee($request->user(), $request->validated('employee_id'));

        return AttendanceResource::collection($queries->month($employee, $request->validated('month')));
    }

    public function summary(AttendanceMonthRequest $request, AttendanceQueries $queries): AnonymousResourceCollection
    {
        $month = $request->validated('month');
        $employees = $queries->summaryEmployees($request->user(), $request->validated('org_unit_id'))
            ->paginate((int) ($request->validated('per_page') ?? 20))->withQueryString();
        $counts = $queries->statusCounts($employees->pluck('id')->all(), $month);
        $employees->each(fn ($e) => $e->setAttribute('attendance_counts', $counts[$e->id] ?? []));

        return AttendanceSummaryResource::collection($employees)
            ->additional(['meta' => ['month' => AttendanceQueries::monthRange($month)[0]->format('Y-m')]]);
    }
}
