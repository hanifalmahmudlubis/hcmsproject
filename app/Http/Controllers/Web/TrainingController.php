<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Training\Actions\RegisterForTraining;
use App\Domain\Training\Actions\StoreCertification;
use App\Domain\Training\Enums\ParticipantStatus as St;
use App\Domain\Training\Models\Training;
use App\Domain\Training\Models\TrainingParticipant;
use App\Http\Controllers\Api\V1\TrainingController as Api;
use App\Http\Controllers\Concerns\ResolvesAttendanceEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Training\CertificationRequest;
use App\Http\Requests\Training\ParticipantResultRequest;
use App\Http\Requests\Training\TrainingRequest;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TrainingController extends Controller
{
    use ResolvesAttendanceEmployee;

    public function index(): View
    {
        Gate::authorize('viewAny', Training::class);

        return view('training.index', ['trainings' => Training::query()->withCount('activeParticipants')->orderByDesc('start_date')->paginate(20)]);
    }

    public function manage(): View
    {
        return view('training.manage', ['trainings' => Training::query()->withCount('activeParticipants')->orderByDesc('start_date')->paginate(20)]);
    }

    public function create(): View
    {
        Gate::authorize('create', Training::class);

        return view('training.create');
    }

    public function store(TrainingRequest $request): RedirectResponse
    {
        Gate::authorize('create', Training::class);
        $training = Training::query()->create($request->validated());

        return to_route('trainings.show', $training)->with('status', __('Pelatihan ditambahkan ke katalog.'));
    }

    public function show(Request $request, Training $training): View
    {
        Gate::authorize('view', $training);
        $own = $request->user()->employee?->id;
        $manage = $request->user()->can('training.manage');

        return view('training.show', [
            'training' => $training->loadCount('activeParticipants'),
            'mine' => $own ? $training->participants()->where('employee_id', $own)->with('approvalRequest')->first() : null,
            'participants' => $manage ? $training->participants()->with(Api::PARTICIPANT_RELATIONS)->orderBy('id')->get() : collect(),
            'manage' => $manage,
        ]);
    }

    public function register(Request $request, Training $training, RegisterForTraining $register): RedirectResponse
    {
        try {
            $register->handle($training, $this->ownEmployee($request->user()), $request->user());
        } catch (DomainError $e) {
            return back()->withErrors(['register' => $e->getMessage()]);
        }

        return to_route('trainings.show', $training)->with('status', __('Pendaftaran diajukan dan menunggu persetujuan.'));
    }

    public function cancel(Request $request, Training $training, ApprovalService $approvals): RedirectResponse
    {
        $participant = $training->participants()->where('employee_id', $this->ownEmployee($request->user())->id)->firstOrFail();

        try {
            $approvals->cancel($participant->approvalRequest, $request->user());
        } catch (DomainError $e) {
            return back()->withErrors(['register' => $e->getMessage()]);
        }

        return to_route('trainings.show', $training)->with('status', __('Pendaftaran dibatalkan.'));
    }

    public function enrollments(Request $request): View
    {
        return view('training.enrollments', ['enrollments' => TrainingParticipant::query()->where('employee_id', $this->ownEmployee($request->user())->id)
            ->with(Api::PARTICIPANT_RELATIONS)->latest('id')->paginate(20)]);
    }

    public function result(ParticipantResultRequest $request, Training $training, string $employee): RedirectResponse
    {
        $participant = $this->participant($training, $employee);
        if (! in_array($participant->status, [St::APPROVED, St::ATTENDED, St::COMPLETED], true)) {
            return back()->withErrors(['status' => __('Peserta belum disetujui.')]);
        }
        $participant->update($request->safe()->only(['status', 'score']));

        return to_route('trainings.show', $training)->with('status', __('Hasil peserta disimpan.'));
    }

    public function certificate(CertificationRequest $request, Training $training, string $employee, StoreCertification $store): RedirectResponse
    {
        $participant = $this->participant($training, $employee);
        $store->handle($participant->employee, $request->user(), $request->safe()->except(['file', 'employee_id']), $request->file('file'), $participant);

        return to_route('trainings.show', $training)->with('status', __('Sertifikat diunggah.'));
    }

    private function participant(Training $training, string $employeePublicId): TrainingParticipant
    {
        Gate::authorize('viewAny', TrainingParticipant::class);

        return $training->participants()->whereHas('employee', fn ($q) => $q->where('public_id', $employeePublicId))->with('employee')->firstOrFail();
    }
}
