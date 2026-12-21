<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Leave\Models\LeaveType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\LeaveTypeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Master jenis cuti (FR-LV-01/02), leave.manage. Hapus = soft delete (riwayat pengajuan tetap merujuk). */
class LeaveTypeController extends Controller
{
    public function index(): View
    {
        return $this->page(null);
    }

    public function edit(LeaveType $leaveType): View
    {
        return $this->page($leaveType);
    }

    public function store(LeaveTypeRequest $request): RedirectResponse
    {
        Gate::authorize('create', LeaveType::class);
        LeaveType::query()->create($request->validated());

        return to_route('leave-types.index')->with('status', __('Jenis cuti ditambahkan.'));
    }

    public function update(LeaveTypeRequest $request, LeaveType $leaveType): RedirectResponse
    {
        Gate::authorize('update', $leaveType);
        $leaveType->update($request->validated());

        return to_route('leave-types.index')->with('status', __('Jenis cuti diperbarui.'));
    }

    public function destroy(LeaveType $leaveType): RedirectResponse
    {
        Gate::authorize('delete', $leaveType);
        $leaveType->delete();

        return to_route('leave-types.index')->with('status', __('Jenis cuti dihapus.'));
    }

    private function page(?LeaveType $editing): View
    {
        Gate::authorize('viewAny', LeaveType::class);

        return view('leave.types', ['types' => LeaveType::query()->orderBy('name')->get(), 'editing' => $editing]);
    }
}
