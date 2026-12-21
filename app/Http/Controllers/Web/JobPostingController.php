<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Recruitment\Enums\RequisitionStatus;
use App\Domain\Recruitment\Models\JobPosting;
use App\Domain\Recruitment\Models\JobRequisition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Recruitment\JobPostingRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JobPostingController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', JobPosting::class);

        return view('recruitment.postings.index', ['postings' => JobPosting::query()->withCount('applications')->latest('id')->paginate(20)]);
    }

    public function create(): View
    {
        Gate::authorize('create', JobPosting::class);

        return view('recruitment.postings.create', [
            'requisitions' => JobRequisition::query()->with('orgUnit:id,name', 'position:id,name')->where('status', RequisitionStatus::APPROVED)->latest('id')->get(),
            'today' => now(config('hcms.display_timezone'))->toDateString(),
        ]);
    }

    public function store(JobPostingRequest $request): RedirectResponse
    {
        Gate::authorize('create', JobPosting::class);
        $posting = JobPosting::query()->create([
            ...$request->safe()->except('requisition_id'), 'is_public' => $request->boolean('is_public'),
            'requisition_id' => JobRequisition::query()->where('public_id', $request->validated('requisition_id'))->value('id'),
        ]);

        return to_route('job-postings.show', $posting)->with('status', __('Lowongan dibuat.'));
    }

    public function show(JobPosting $jobPosting): View
    {
        Gate::authorize('view', $jobPosting);

        return view('recruitment.postings.show', ['posting' => $jobPosting->loadCount('applications')->load('requisition.orgUnit:id,name')]);
    }

    /** Buka/tutup & ubah isi. */
    public function update(JobPostingRequest $request, JobPosting $jobPosting): RedirectResponse
    {
        Gate::authorize('update', $jobPosting);
        $jobPosting->update([...$request->validated(), ...($request->has('is_public') || $request->has('title') ? ['is_public' => $request->boolean('is_public')] : [])]);

        return to_route('job-postings.show', $jobPosting)->with('status', __('Lowongan diperbarui.'));
    }
}
