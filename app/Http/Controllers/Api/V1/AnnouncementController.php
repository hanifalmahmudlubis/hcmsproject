<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Announcement\Actions\SaveAnnouncement;
use App\Domain\Announcement\Actions\VisibleAnnouncements;
use App\Domain\Announcement\Models\Announcement;
use App\Http\Controllers\Controller;
use App\Http\Requests\Announcement\AnnouncementRequest;
use App\Http\Resources\Announcement\AnnouncementResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Pengumuman (FR-ANN). Karyawan hanya melihat yang tayang & menargetkan dirinya; ?scope=manage (HR) semua + jumlah pembaca. */
class AnnouncementController extends Controller
{
    public function index(Request $request, VisibleAnnouncements $visible): AnonymousResourceCollection
    {
        $request->validate(['scope' => ['nullable', 'in:own,manage']]);
        if ($request->query('scope') === 'manage') {
            Gate::authorize('create', Announcement::class);

            return AnnouncementResource::collection(Announcement::query()->withCount('reads')->orderByDesc('is_pinned')->orderByDesc('id')->paginate(20));
        }

        return AnnouncementResource::collection($visible->handle($request->user()));
    }

    public function store(AnnouncementRequest $request, SaveAnnouncement $save): JsonResponse
    {
        return (new AnnouncementResource($save->handle(null, $request->user(), $request->validated())))->response()->setStatusCode(201);
    }

    public function update(AnnouncementRequest $request, Announcement $announcement, SaveAnnouncement $save): AnnouncementResource
    {
        return new AnnouncementResource($save->handle($announcement, $request->user(), $request->validated()));
    }

    public function read(Request $request, string $announcement, VisibleAnnouncements $visible): JsonResponse
    {
        $visible->markRead($request->user(), $visible->find($request->user(), $announcement));

        return response()->json(['data' => ['is_read' => true]]);
    }
}
