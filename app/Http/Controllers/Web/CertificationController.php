<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Training\Actions\StoreCertification;
use App\Domain\Training\Models\Certification;
use App\Http\Controllers\Concerns\ResolvesAttendanceEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Training\CertificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Sertifikasi milik sendiri. */
class CertificationController extends Controller
{
    use ResolvesAttendanceEmployee;

    public function index(Request $request): View
    {
        return view('training.certifications', ['certifications' => Certification::query()->where('employee_id', $this->ownEmployee($request->user())->id)
            ->orderBy('expires_at')->orderByDesc('id')->paginate(20)]);
    }

    public function store(CertificationRequest $request, StoreCertification $store): RedirectResponse
    {
        $store->handle($this->ownEmployee($request->user()), $request->user(), $request->safe()->except(['file', 'employee_id']), $request->file('file'));

        return to_route('certifications.index')->with('status', __('Sertifikasi disimpan.'));
    }

    public function file(Request $request, Certification $certification): StreamedResponse
    {
        abort_unless($request->user()->can('view', $certification) && $certification->document, 404);
        $path = $certification->document->path;

        return Storage::disk(config('hcms.attendance.photo_disk'))->download($path, 'sertifikat-'.$certification->public_id.'.'.pathinfo($path, PATHINFO_EXTENSION));
    }
}
