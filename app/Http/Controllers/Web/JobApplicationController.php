<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Recruitment\Actions\HireApplication;
use App\Domain\Recruitment\Actions\MoveApplicationStage;
use App\Domain\Recruitment\Models\JobApplication;
use App\Http\Controllers\Api\V1\JobApplicationController as Api;
use App\Http\Controllers\Controller;
use App\Http\Requests\Recruitment\HireRequest;
use App\Http\Requests\Recruitment\StageRequest;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JobApplicationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', JobApplication::class);
        $apps = JobApplication::query()->with(Api::RELATIONS)->latest('id')
            ->when($request->query('stage'), fn ($q, $v) => $q->where('stage', $v))
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v));

        return view('recruitment.applications.index', ['applications' => $apps->paginate(20)->withQueryString()]);
    }

    public function show(JobApplication $application): View
    {
        Gate::authorize('view', $application);

        return view('recruitment.applications.show', ['application' => $application->load([...Api::RELATIONS, 'activities']), 'today' => now(config('hcms.display_timezone'))->toDateString()]);
    }

    public function stage(StageRequest $request, JobApplication $application, MoveApplicationStage $move): RedirectResponse
    {
        Gate::authorize('update', $application);

        try {
            $move->handle($application, $request->user(), $request->validated('stage'), $request->validated('note'));
        } catch (DomainError $e) {
            return back()->withErrors(['stage' => $e->getMessage()]);
        }

        return to_route('applications.show', $application)->with('status', __('Tahap lamaran diperbarui.'));
    }

    public function hire(HireRequest $request, JobApplication $application, HireApplication $hire): RedirectResponse
    {
        Gate::authorize('update', $application);

        try {
            $hire->handle($application, $request->user(), $request->validated());
        } catch (DomainError $e) {
            return back()->withErrors(['join_date' => $e->getMessage()]);
        }

        return to_route('applications.show', $application)->with('status', __('Kandidat dijadikan karyawan dan checklist onboarding dibuat.'));
    }

    public function cv(JobApplication $application): StreamedResponse
    {
        Gate::authorize('view', $application);
        abort_unless($application->candidate->cv_path, 404);

        return Storage::disk(config('hcms.attendance.photo_disk'))->download($application->candidate->cv_path, 'cv-'.$application->public_id.'.pdf');
    }
}
