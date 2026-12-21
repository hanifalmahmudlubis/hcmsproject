<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Recruitment\Actions\ApplyToPosting;
use App\Domain\Recruitment\Models\JobPosting;
use App\Domain\Recruitment\Services\ApplyFormToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Recruitment\ApplyRequest;
use Illuminate\Http\JsonResponse;

/** Endpoint karir publik tanpa login (docs/08 §4): hanya lowongan publik yang sedang buka. */
class PublicJobController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => JobPosting::query()->openPublic()->orderByDesc('open_date')->limit(100)->get()->map(fn ($p) => self::present($p))]);
    }

    public function show(JobPosting $jobPosting): JsonResponse
    {
        abort_unless($this->isOpen($jobPosting), 404);

        return response()->json(['data' => [...self::present($jobPosting), 'form_token' => ApplyFormToken::issue($jobPosting)]]);
    }

    public function apply(ApplyRequest $request, JobPosting $jobPosting, ApplyToPosting $apply): JsonResponse
    {
        abort_unless($this->isOpen($jobPosting), 404);
        $application = $apply->handle($jobPosting, $request->safe()->only(['name', 'email', 'phone']), $request->file('cv'));

        return response()->json(['data' => ['reference' => $application->public_id, 'message' => __('Lamaran Anda sudah kami terima.')]], 201);
    }

    private function isOpen(JobPosting $posting): bool
    {
        return JobPosting::query()->openPublic()->whereKey($posting->id)->exists();
    }

    /** @return array<string, mixed> */
    public static function present(JobPosting $p): array
    {
        return [
            'id' => $p->public_id, 'title' => $p->title, 'description' => $p->description,
            'open_date' => $p->open_date->toDateString(), 'close_date' => $p->close_date?->toDateString(),
        ];
    }
}
