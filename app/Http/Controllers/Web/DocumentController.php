<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Document\Actions\DeleteDocument;
use App\Domain\Document\Actions\UploadDocument;
use App\Domain\Document\Models\Document;
use App\Domain\Employee\Models\Employee;
use App\Http\Controllers\Concerns\ResolvesAttendanceEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Document\StoreDocumentRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Dokumen karyawan (docs/10). Di luar hak baca → 404. Unduhan lewat route bertanda tangan 5 menit. */
class DocumentController extends Controller
{
    use ResolvesAttendanceEmployee;

    public function mine(Request $request): View
    {
        return $this->page($request, $this->ownEmployee($request->user()));
    }

    public function index(Request $request, string $employee): View
    {
        return $this->page($request, $this->findVisibleEmployee($request->user(), $employee));
    }

    public function store(StoreDocumentRequest $request, string $employee, UploadDocument $upload): RedirectResponse
    {
        $target = $this->findVisibleEmployee($request->user(), $employee);
        $upload->handle($target, $request->user(), $request->file('file'), $request->safe()->except('file'));

        return to_route('employees.documents.index', $target)->with('status', __('Dokumen diunggah.'));
    }

    public function destroy(Request $request, Document $document, DeleteDocument $delete): RedirectResponse
    {
        $employee = $document->employee;
        $delete->handle($document, $request->user());

        return to_route('employees.documents.index', $employee)->with('status', __('Dokumen dihapus.'));
    }

    public function download(Request $request, Document $document): StreamedResponse
    {
        abort_unless(Document::query()->readableBy($request->user())->whereKey($document->id)->exists(), 404);
        $disk = Storage::disk(config('hcms.documents.disk'));
        abort_unless($disk->exists($document->path), 404);

        return $disk->response($document->path, Str::slug($document->title).'.'.pathinfo($document->path, PATHINFO_EXTENSION), [
            'Content-Type' => $document->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function page(Request $request, Employee $employee): View
    {
        $user = $request->user();

        return view('documents.index', [
            'employee' => $employee,
            'documents' => Document::query()->readableBy($user)->where('employee_id', $employee->id)->orderByDesc('id')->paginate(20),
            'canManage' => $user->can('document.manage'),
            'isOwn' => $employee->id === $user->employee?->id,
        ]);
    }
}
