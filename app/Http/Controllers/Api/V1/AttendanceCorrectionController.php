<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Attendance\Actions\SubmitAttendanceCorrection;
use App\Domain\Attendance\Models\AttendanceCorrection;
use App\Http\Controllers\Concerns\ResolvesAttendanceEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\AttendanceCorrectionRequest;
use App\Http\Resources\Attendance\AttendanceCorrectionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/** Koreksi absen (FR-ATT-08) — submit + mulai approval. */
class AttendanceCorrectionController extends Controller
{
    use ResolvesAttendanceEmployee;

    public function store(AttendanceCorrectionRequest $request, SubmitAttendanceCorrection $submit): JsonResponse
    {
        Gate::authorize('create', AttendanceCorrection::class);
        $correction = $submit->handle($this->ownEmployee($request->user()), $request->user(), $request->validated());

        return (new AttendanceCorrectionResource($correction->load('approvalRequest')))->response()->setStatusCode(201);
    }
}
