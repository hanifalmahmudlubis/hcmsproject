<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Recruitment\Actions\ApplyToPosting;
use App\Domain\Recruitment\Models\JobPosting;
use App\Domain\Recruitment\Services\ApplyFormToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Recruitment\ApplyRequest;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Halaman karir publik (tanpa login). Lowongan tertutup/non-publik → 404. */
class CareersController extends Controller
{
    public function index(): View
    {
        return view('careers.index', ['postings' => JobPosting::query()->openPublic()->orderByDesc('open_date')->limit(100)->get()]);
    }

    public function show(JobPosting $jobPosting): View
    {
        abort_unless(JobPosting::query()->openPublic()->whereKey($jobPosting->id)->exists(), 404);

        return view('careers.show', ['posting' => $jobPosting, 'token' => ApplyFormToken::issue($jobPosting)]);
    }

    public function apply(ApplyRequest $request, JobPosting $jobPosting, ApplyToPosting $apply): RedirectResponse
    {
        abort_unless(JobPosting::query()->openPublic()->whereKey($jobPosting->id)->exists(), 404);

        try {
            $apply->handle($jobPosting, $request->safe()->only(['name', 'email', 'phone']), $request->file('cv'));
        } catch (DomainError $e) {
            return back()->withErrors(['email' => $e->getMessage()])->withInput($request->except('cv'));
        }

        return to_route('careers.show', $jobPosting)->with('status', __('Lamaran Anda sudah kami terima. Terima kasih!'));
    }
}
