<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Employee\Models\Employee;
use App\Domain\Training\Actions\StoreCertification;
use App\Domain\Training\Models\Certification;
use App\Http\Controllers\Concerns\ResolvesAttendanceEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Training\CertificationRequest;
use App\Http\Resources\Training\CertificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Sertifikasi: milik sendiri; training.manage melihat/mengunggah untuk semua. File privat, diunduh lewat Policy. */
class CertificationController extends Controller
{
    use ResolvesAttendanceEmployee;

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Certification::query()->with('employee:id,public_id,full_name')->orderBy('expires_at')->orderByDesc('id');
        $request->user()->can('training.manage') && $request->query('scope') === 'all'
            ? null : $query->where('employee_id', $this->ownEmployee($request->user())->id);

        return CertificationResource::collection($query->paginate(20));
    }

    public function store(CertificationRequest $request, StoreCertification $store): JsonResponse
    {
        $employee = $request->validated('employee_id') && $request->user()->can('training.manage')
            ? Employee::query()->where('public_id', $request->validated('employee_id'))->firstOrFail()
            : $this->ownEmployee($request->user());
        $cert = $store->handle($employee, $request->user(), $request->safe()->except(['file', 'employee_id']), $request->file('file'));

        return (new CertificationResource($cert->load('employee:id,public_id,full_name')))->response()->setStatusCode(201);
    }

    public function file(Request $request, Certification $certification): StreamedResponse
    {
        abort_unless($request->user()->can('view', $certification), 404);
        $document = $certification->document;
        abort_unless($document, 404);

        return Storage::disk(config('hcms.attendance.photo_disk'))->download($document->path, 'sertifikat-'.$certification->public_id.'.'.pathinfo($document->path, PATHINFO_EXTENSION));
    }
}
