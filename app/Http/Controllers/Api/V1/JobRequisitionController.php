<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Organization\Models\Position;
use App\Domain\Recruitment\Actions\SubmitJobRequisition;
use App\Domain\Recruitment\Models\JobRequisition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Recruitment\JobRequisitionRequest;
use App\Http\Resources\Recruitment\JobRequisitionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Permintaan tenaga kerja / MPP (FR-REC-01). Pemohon melihat miliknya; recruiter semua; lainnya 404. */
class JobRequisitionController extends Controller
{
    public const RELATIONS = ['orgUnit:id,code,name', 'position:id,code,name', 'requestedBy:id,name', 'approvalRequest.currentApprover:id,name'];

    /** @return array<string, mixed> kode unit/jabatan → id */
    public static function attributes(array $validated): array
    {
        $out = collect($validated)->only(['quantity', 'reason'])->all();
        if (isset($validated['org_unit'])) {
            $out['org_unit_id'] = OrgUnit::query()->where('code', $validated['org_unit'])->value('id');
        }
        if (array_key_exists('position', $validated)) {
            $out['position_id'] = $validated['position'] ? Position::query()->where('code', $validated['position'])->value('id') : null;
        }

        return $out;
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', JobRequisition::class);
        $query = JobRequisition::query()->with(self::RELATIONS)->latest('id');
        $request->user()->can('recruitment.manage') || $query->where('requested_by', $request->user()->id);
        $request->filled('status') && $query->where('status', $request->query('status'));

        return JobRequisitionResource::collection($query->paginate(20));
    }

    public function store(JobRequisitionRequest $request, SubmitJobRequisition $submit): JsonResponse
    {
        Gate::authorize('create', JobRequisition::class);
        $requisition = $submit->handle($request->user(), self::attributes($request->validated()));

        return (new JobRequisitionResource($requisition->load(self::RELATIONS)))->response()->setStatusCode(201);
    }

    public function show(Request $request, JobRequisition $jobRequisition): JobRequisitionResource
    {
        abort_unless($request->user()->can('view', $jobRequisition), 404);

        return new JobRequisitionResource($jobRequisition->load(self::RELATIONS));
    }

    /** Hanya saat dikembalikan approver: perbaiki lalu ajukan ulang. */
    public function update(JobRequisitionRequest $request, JobRequisition $jobRequisition, SubmitJobRequisition $submit): JobRequisitionResource
    {
        abort_unless($request->user()->can('view', $jobRequisition), 404);
        Gate::authorize('update', $jobRequisition);

        return new JobRequisitionResource($submit->resubmit($jobRequisition, $request->user(), self::attributes($request->validated()))->load(self::RELATIONS));
    }
}
