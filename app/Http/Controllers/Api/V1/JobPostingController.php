<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Recruitment\Models\JobPosting;
use App\Domain\Recruitment\Models\JobRequisition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Recruitment\JobPostingRequest;
use App\Http\Resources\Recruitment\JobPostingResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Lowongan (FR-REC-02): dibuat dari requisition APPROVED; tutup = isi close_date. */
class JobPostingController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', JobPosting::class);

        return JobPostingResource::collection(JobPosting::query()->with('requisition:id,public_id')->withCount('applications')->latest('id')->paginate(20));
    }

    public function store(JobPostingRequest $request): JsonResponse
    {
        Gate::authorize('create', JobPosting::class);
        $data = $request->safe()->except('requisition_id');
        $posting = JobPosting::query()->create([...$data, 'requisition_id' => JobRequisition::query()->where('public_id', $request->validated('requisition_id'))->value('id')]);

        return (new JobPostingResource($posting->load('requisition:id,public_id')))->response()->setStatusCode(201);
    }

    public function show(JobPosting $jobPosting): JobPostingResource
    {
        Gate::authorize('view', $jobPosting);

        return new JobPostingResource($jobPosting->load('requisition:id,public_id')->loadCount('applications'));
    }

    public function update(JobPostingRequest $request, JobPosting $jobPosting): JobPostingResource
    {
        Gate::authorize('update', $jobPosting);
        $jobPosting->update($request->validated());

        return new JobPostingResource($jobPosting->load('requisition:id,public_id')->loadCount('applications'));
    }
}
