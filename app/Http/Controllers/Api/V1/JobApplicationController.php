<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Recruitment\Actions\HireApplication;
use App\Domain\Recruitment\Actions\MoveApplicationStage;
use App\Domain\Recruitment\Models\JobApplication;
use App\Http\Controllers\Controller;
use App\Http\Requests\Recruitment\HireRequest;
use App\Http\Requests\Recruitment\StageRequest;
use App\Http\Resources\Recruitment\JobApplicationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Lamaran & tahapan seleksi (FR-REC-04). Data kandidat hanya untuk recruitment.manage. */
class JobApplicationController extends Controller
{
    public const RELATIONS = ['posting:id,public_id,title', 'candidate'];

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', JobApplication::class);
        $request->validate(['stage' => ['nullable', 'string'], 'status' => ['nullable', 'string'], 'posting' => ['nullable', 'uuid']]);
        $query = JobApplication::query()->with(self::RELATIONS)->latest('id')
            ->when($request->query('stage'), fn ($q, $v) => $q->where('stage', $v))
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->query('posting'), fn ($q, $v) => $q->whereHas('posting', fn ($p) => $p->where('public_id', $v)));

        return JobApplicationResource::collection($query->paginate(20));
    }

    public function show(JobApplication $application): JobApplicationResource
    {
        Gate::authorize('view', $application);

        return new JobApplicationResource($application->load([...self::RELATIONS, 'activities']));
    }

    public function stage(StageRequest $request, JobApplication $application, MoveApplicationStage $move): JobApplicationResource
    {
        Gate::authorize('update', $application);
        $move->handle($application, $request->user(), $request->validated('stage'), $request->validated('note'));

        return new JobApplicationResource($application->refresh()->load([...self::RELATIONS, 'activities']));
    }

    public function hire(HireRequest $request, JobApplication $application, HireApplication $hire): JsonResponse
    {
        Gate::authorize('update', $application);
        $employee = $hire->handle($application, $request->user(), $request->validated());

        return response()->json(['data' => ['application' => $application->refresh()->public_id, 'status' => 'HIRED', 'employee_id' => $employee->public_id]], 201);
    }

    public function cv(JobApplication $application): StreamedResponse
    {
        Gate::authorize('view', $application);
        $path = $application->candidate->cv_path;
        abort_unless($path, 404);

        return Storage::disk(config('hcms.attendance.photo_disk'))->download($path, 'cv-'.$application->public_id.'.pdf');
    }
}
