<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Document\Actions\DeleteDocument;
use App\Domain\Document\Actions\UploadDocument;
use App\Domain\Document\Models\Document;
use App\Http\Controllers\Concerns\FindsVisibleEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Document\StoreDocumentRequest;
use App\Http\Resources\Document\DocumentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

/** Dokumen karyawan (FR-DOC). Karyawan/dokumen di luar hak baca → 404. */
class DocumentController extends Controller
{
    use FindsVisibleEmployee;

    public function index(Request $request, string $employee): AnonymousResourceCollection
    {
        $target = $this->findVisibleEmployee($request->user(), $employee);

        return DocumentResource::collection(Document::query()->readableBy($request->user())
            ->where('employee_id', $target->id)->orderByDesc('id')->paginate(20));
    }

    public function store(StoreDocumentRequest $request, string $employee, UploadDocument $upload): JsonResponse
    {
        $document = $upload->handle($this->findVisibleEmployee($request->user(), $employee), $request->user(),
            $request->file('file'), $request->safe()->except('file'));

        return (new DocumentResource($document))->response()->setStatusCode(201);
    }

    /** Sama dengan slip gaji: 200 {data:{url}} bertanda tangan 5 menit. */
    public function download(Request $request, string $document): JsonResponse
    {
        $doc = Document::query()->readableBy($request->user())->where('documents.public_id', $document)->firstOrFail();

        return response()->json(['data' => [
            'url' => URL::temporarySignedRoute('documents.download', now()->addMinutes(5), ['document' => $doc->public_id]),
            'expires_in' => 300,
        ]]);
    }

    public function destroy(Request $request, Document $document, DeleteDocument $delete): Response
    {
        $delete->handle($document, $request->user());

        return response()->noContent();
    }
}
