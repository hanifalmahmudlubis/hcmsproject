<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Training\Actions\RegisterForTraining;
use App\Domain\Training\Actions\StoreCertification;
use App\Domain\Training\Enums\ParticipantStatus as St;
use App\Domain\Training\Models\Training;
use App\Domain\Training\Models\TrainingParticipant;
use App\Http\Controllers\Concerns\ResolvesAttendanceEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Training\CertificationRequest;
use App\Http\Requests\Training\ParticipantResultRequest;
use App\Http\Requests\Training\TrainingRequest;
use App\Http\Resources\Training\CertificationResource;
use App\Http\Resources\Training\TrainingParticipantResource;
use App\Http\Resources\Training\TrainingResource;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Katalog, pendaftaran, kehadiran & hasil pelatihan (FR-TRN-01..04). Peserta orang lain hanya untuk training.manage. */
class TrainingController extends Controller
{
    use ResolvesAttendanceEmployee;

    public const PARTICIPANT_RELATIONS = ['training:id,public_id,title,start_date', 'employee:id,public_id,full_name', 'approvalRequest.currentApprover:id,name'];

    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Training::class);

        return TrainingResource::collection(Training::query()->withCount('activeParticipants')->orderByDesc('start_date')->paginate(20));
    }

    public function store(TrainingRequest $request): JsonResponse
    {
        Gate::authorize('create', Training::class);

        return (new TrainingResource(Training::query()->create($request->validated())))->response()->setStatusCode(201);
    }

    public function show(Training $training): TrainingResource
    {
        Gate::authorize('view', $training);

        return new TrainingResource($training->loadCount('activeParticipants'));
    }

    public function update(TrainingRequest $request, Training $training): TrainingResource
    {
        Gate::authorize('update', $training);
        $training->update($request->validated());

        return new TrainingResource($training->loadCount('activeParticipants'));
    }

    public function register(Request $request, Training $training, RegisterForTraining $register): JsonResponse
    {
        $participant = $register->handle($training, $this->ownEmployee($request->user()), $request->user());

        return (new TrainingParticipantResource($participant->load(self::PARTICIPANT_RELATIONS)))->response()->setStatusCode(201);
    }

    public function cancel(Request $request, Training $training, ApprovalService $approvals): TrainingParticipantResource
    {
        $participant = $this->ownParticipant($request, $training);
        $approvals->cancel($participant->approvalRequest, $request->user());

        return new TrainingParticipantResource($participant->refresh()->load(self::PARTICIPANT_RELATIONS));
    }

    public function enrollments(Request $request): AnonymousResourceCollection
    {
        return TrainingParticipantResource::collection(TrainingParticipant::query()->where('employee_id', $this->ownEmployee($request->user())->id)
            ->with(self::PARTICIPANT_RELATIONS)->latest('id')->paginate(20));
    }

    public function participants(Training $training): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', TrainingParticipant::class);

        return TrainingParticipantResource::collection($training->participants()->with(self::PARTICIPANT_RELATIONS)->orderBy('id')->paginate(50));
    }

    /** Catat kehadiran/kelulusan: hanya peserta yang sudah disetujui. */
    public function result(ParticipantResultRequest $request, Training $training, string $employee): TrainingParticipantResource
    {
        $participant = $this->participantOf($training, $employee);
        Gate::authorize('update', $participant);
        if (! in_array($participant->status, [St::APPROVED, St::ATTENDED, St::COMPLETED], true)) {
            throw DomainError::conflict('PARTICIPANT_NOT_APPROVED', __('Peserta belum disetujui.'));
        }
        $participant->update($request->safe()->only(['status', 'score']));

        return new TrainingParticipantResource($participant->load(self::PARTICIPANT_RELATIONS));
    }

    public function certificate(CertificationRequest $request, Training $training, string $employee, StoreCertification $store): JsonResponse
    {
        $participant = $this->participantOf($training, $employee);
        Gate::authorize('update', $participant);
        $cert = $store->handle($participant->employee, $request->user(), $request->safe()->except(['file', 'employee_id']), $request->file('file'), $participant);

        return (new CertificationResource($cert->load('employee:id,public_id,full_name')))->response()->setStatusCode(201);
    }

    private function participantOf(Training $training, string $employeePublicId): TrainingParticipant
    {
        Gate::authorize('viewAny', TrainingParticipant::class);

        return $training->participants()->whereHas('employee', fn ($q) => $q->where('public_id', $employeePublicId))->with('employee')->firstOrFail();
    }

    private function ownParticipant(Request $request, Training $training): TrainingParticipant
    {
        return $training->participants()->where('employee_id', $this->ownEmployee($request->user())->id)->firstOrFail();
    }
}
