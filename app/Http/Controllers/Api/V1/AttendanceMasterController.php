<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Attendance\Models\Holiday;
use App\Domain\Attendance\Models\WorkLocation;
use App\Domain\Attendance\Models\WorkSchedule;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\HolidayRequest;
use App\Http\Requests\Attendance\WorkLocationRequest;
use App\Http\Requests\Attendance\WorkScheduleRequest;
use App\Http\Resources\Attendance\HolidayResource;
use App\Http\Resources\Attendance\WorkLocationResource;
use App\Http\Resources\Attendance\WorkScheduleResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Master absensi: lokasi kerja, jadwal kerja (attendance.manage), kalender libur (baca: semua; tulis: HR). */
class AttendanceMasterController extends Controller
{
    public function locationIndex(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', WorkLocation::class);

        return WorkLocationResource::collection(WorkLocation::query()->orderBy('name')->get());
    }

    public function locationStore(WorkLocationRequest $request): JsonResponse
    {
        Gate::authorize('create', WorkLocation::class);

        return (new WorkLocationResource(WorkLocation::query()->create($request->validated())->refresh()))->response()->setStatusCode(201);
    }

    public function locationUpdate(WorkLocationRequest $request, WorkLocation $workLocation): WorkLocationResource
    {
        Gate::authorize('update', $workLocation);
        $workLocation->update($request->validated());

        return new WorkLocationResource($workLocation);
    }

    public function scheduleIndex(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', WorkSchedule::class);

        return WorkScheduleResource::collection(WorkSchedule::query()->orderBy('name')->get());
    }

    public function scheduleStore(WorkScheduleRequest $request): JsonResponse
    {
        Gate::authorize('create', WorkSchedule::class);

        return (new WorkScheduleResource(WorkSchedule::query()->create($request->schedule())))->response()->setStatusCode(201);
    }

    public function scheduleUpdate(WorkScheduleRequest $request, WorkSchedule $workSchedule): WorkScheduleResource
    {
        Gate::authorize('update', $workSchedule);
        $workSchedule->update($request->schedule());

        return new WorkScheduleResource($workSchedule);
    }

    public function holidayIndex(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Holiday::class);
        $year = $request->validate(['year' => ['nullable', 'integer', 'between:2000,2100']])['year'] ?? null;

        return HolidayResource::collection(Holiday::query()->when($year, fn ($q, $y) => $q->whereYear('date', (int) $y))->orderBy('date')->get());
    }

    public function holidayStore(HolidayRequest $request): JsonResponse
    {
        Gate::authorize('create', Holiday::class);

        return (new HolidayResource(Holiday::query()->create($request->validated())))->response()->setStatusCode(201);
    }
}
