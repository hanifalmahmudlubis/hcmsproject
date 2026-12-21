<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Recruitment\Actions\SubmitJobRequisition;
use App\Domain\Recruitment\Models\JobRequisition;
use App\Http\Controllers\Api\V1\JobRequisitionController as Api;
use App\Http\Controllers\Controller;
use App\Http\Requests\Recruitment\JobRequisitionRequest;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Permintaan tenaga kerja (MPP). Pemohon melihat miliknya; recruiter semua. */
class JobRequisitionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', JobRequisition::class);
        $query = JobRequisition::query()->with(Api::RELATIONS)->latest('id');
        $request->user()->can('recruitment.manage') || $query->where('requested_by', $request->user()->id);

        return view('recruitment.requisitions.index', ['requisitions' => $query->paginate(20)]);
    }

    public function create(): View
    {
        Gate::authorize('create', JobRequisition::class);

        return view('recruitment.requisitions.create', ['units' => OrgUnit::query()->orderBy('name')->get(['code', 'name'])]);
    }

    public function store(JobRequisitionRequest $request, SubmitJobRequisition $submit): RedirectResponse
    {
        Gate::authorize('create', JobRequisition::class);

        try {
            $requisition = $submit->handle($request->user(), Api::attributes($request->validated()));
        } catch (DomainError $e) {
            return back()->withErrors(['org_unit' => $e->getMessage()])->withInput();
        }

        return to_route('job-requisitions.show', $requisition)->with('status', __('Permintaan tenaga kerja diajukan dan menunggu persetujuan.'));
    }

    public function show(Request $request, JobRequisition $jobRequisition): View
    {
        abort_unless($request->user()->can('view', $jobRequisition), 404);

        return view('recruitment.requisitions.show', ['requisition' => $jobRequisition->load([...Api::RELATIONS, 'approvalRequest.actions.actor:id,name', 'approvalRequest.actions.onBehalfOf:id,name'])]);
    }
}
