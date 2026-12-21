<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Announcement\Actions\SaveAnnouncement;
use App\Domain\Announcement\Actions\VisibleAnnouncements;
use App\Domain\Announcement\Models\Announcement;
use App\Domain\Organization\Models\OrgUnit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Announcement\AnnouncementRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pengumuman (M14, docs/10). Detail otomatis menandai dibaca; di luar target → 404. */
class AnnouncementController extends Controller
{
    public function index(Request $request, VisibleAnnouncements $visible): View
    {
        return view('announcements.index', ['announcements' => $visible->handle($request->user())]);
    }

    public function show(Request $request, string $announcement, VisibleAnnouncements $visible): View
    {
        $item = $visible->find($request->user(), $announcement);
        $visible->markRead($request->user(), $item);

        return view('announcements.show', ['announcement' => $item]);
    }

    public function manage(): View
    {
        return view('announcements.manage', ['announcements' => Announcement::query()->withCount('reads')->orderByDesc('is_pinned')->orderByDesc('id')->paginate(20)]);
    }

    public function create(): View
    {
        return view('announcements.form', ['announcement' => null, 'units' => OrgUnit::query()->orderBy('name')->get(['code', 'name'])]);
    }

    public function edit(Announcement $announcement): View
    {
        return view('announcements.form', ['announcement' => $announcement, 'units' => OrgUnit::query()->orderBy('name')->get(['code', 'name'])]);
    }

    public function store(AnnouncementRequest $request, SaveAnnouncement $save): RedirectResponse
    {
        $save->handle(null, $request->user(), $request->validated());

        return to_route('announcements.manage')->with('status', __('Pengumuman disimpan.'));
    }

    public function update(AnnouncementRequest $request, Announcement $announcement, SaveAnnouncement $save): RedirectResponse
    {
        $save->handle($announcement, $request->user(), $request->validated());

        return to_route('announcements.manage')->with('status', __('Pengumuman diperbarui.'));
    }
}
