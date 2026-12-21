<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\BusinessTrip\Actions\CancelBusinessTrip;
use App\Domain\BusinessTrip\Actions\RealizeBusinessTrip;
use App\Domain\BusinessTrip\Actions\SaveBusinessTrip;
use App\Domain\BusinessTrip\Actions\SubmitBusinessTrip;
use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Domain\Employee\Models\Employee;
use App\Http\Controllers\Api\V1\BusinessTripController as Api;
use App\Http\Controllers\Concerns\ResolvesAttendanceEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\BusinessTrip\BusinessTripRequest;
use App\Http\Requests\BusinessTrip\RealizationRequest;
use App\Http\Requests\CancelRequest;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Perjalanan dinas milik sendiri (FR-BT). Aksi approver ada di inbox approval; laporan di BusinessTripReportController. */
class BusinessTripController extends Controller
{
    use ResolvesAttendanceEmployee;

    public function index(Request $request): View
    {
        $own = $this->ownEmployee($request->user())->id;

        return view('business-trips.index', [
            'trips' => BusinessTrip::query()->with(Api::RELATIONS)
                ->where(fn ($q) => $q->where('requester_id', $own)
                    ->orWhere(fn ($m) => $m->where('status', '!=', 'DRAFT')->whereHas('participants', fn ($p) => $p->whereKey($own))))
                ->orderByDesc('depart_date')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', BusinessTrip::class);

        return view('business-trips.form', ['trip' => null, 'colleagues' => $this->colleagues($request)]);
    }

    public function store(BusinessTripRequest $request, SaveBusinessTrip $save): RedirectResponse
    {
        Gate::authorize('create', BusinessTrip::class);

        try {
            $trip = $save->handle($this->ownEmployee($request->user()), $request->validated());
        } catch (DomainError $e) {
            return back()->withErrors($e->details ?: ['destination' => $e->getMessage()])->withInput();
        }

        return to_route('business-trips.show', $trip)->with('status', __('Draf dinas disimpan. Periksa anggaran lalu ajukan.'));
    }

    public function show(Request $request, BusinessTrip $businessTrip): View
    {
        abort_unless($request->user()->can('view', $businessTrip), 404);

        return view('business-trips.show', ['trip' => $businessTrip->load(Api::DETAIL_RELATIONS)]);
    }

    public function edit(Request $request, BusinessTrip $businessTrip): View
    {
        abort_unless($request->user()->can('view', $businessTrip), 404);
        Gate::authorize('update', $businessTrip);

        return view('business-trips.form', ['trip' => $businessTrip->load(['participants', 'costs']), 'colleagues' => $this->colleagues($request)]);
    }

    public function update(BusinessTripRequest $request, BusinessTrip $businessTrip, SaveBusinessTrip $save): RedirectResponse
    {
        abort_unless($request->user()->can('view', $businessTrip), 404);
        Gate::authorize('update', $businessTrip);

        try {
            $save->handle($this->ownEmployee($request->user()), $request->validated(), $businessTrip);
        } catch (DomainError $e) {
            return back()->withErrors($e->details ?: ['destination' => $e->getMessage()])->withInput();
        }

        return to_route('business-trips.show', $businessTrip)->with('status', __('Perubahan dinas disimpan.'));
    }

    public function submit(Request $request, BusinessTrip $businessTrip, SubmitBusinessTrip $submit): RedirectResponse
    {
        abort_unless($request->user()->can('view', $businessTrip), 404);
        Gate::authorize('submit', $businessTrip);

        try {
            $submit->handle($businessTrip, $request->user());
        } catch (DomainError $e) {
            return back()->withErrors(['submit' => $e->getMessage()]);
        }

        return to_route('business-trips.show', $businessTrip)->with('status', __('Dinas diajukan dan menunggu persetujuan.'));
    }

    public function realizationForm(Request $request, BusinessTrip $businessTrip): View
    {
        abort_unless($request->user()->can('view', $businessTrip), 404);
        Gate::authorize('realize', $businessTrip);

        return view('business-trips.realization', ['trip' => $businessTrip->load('costs')]);
    }

    public function realization(RealizationRequest $request, BusinessTrip $businessTrip, RealizeBusinessTrip $realize): RedirectResponse
    {
        abort_unless($request->user()->can('view', $businessTrip), 404);
        Gate::authorize('realize', $businessTrip);

        try {
            $realize->handle($businessTrip, $request->user(), $request->actuals());
        } catch (DomainError $e) {
            return back()->withErrors(['realization' => $e->getMessage()])->withInput();
        }

        return to_route('business-trips.show', $businessTrip)->with('status', __('Realisasi biaya disimpan.'));
    }

    public function cancel(CancelRequest $request, BusinessTrip $businessTrip, CancelBusinessTrip $cancel): RedirectResponse
    {
        abort_unless($request->user()->can('view', $businessTrip), 404);
        Gate::authorize('cancel', $businessTrip);

        try {
            $cancel->handle($businessTrip, $request->user(), $request->validated('note'));
        } catch (DomainError $e) {
            return back()->withErrors(['note' => $e->getMessage()]);
        }

        return to_route('business-trips.show', $businessTrip)->with('status', __('Pembatalan dinas diproses.'));
    }

    /** Pilihan peserta di form: rekan dalam scope pemohon (API menerima karyawan aktif mana pun). @return array<string, string> public_id => nama */
    private function colleagues(Request $request): array
    {
        return Employee::query()->visibleTo($request->user())->where('status', 'ACTIVE')->whereKeyNot($this->ownEmployee($request->user())->id)
            ->orderBy('full_name')->limit(300)->pluck('full_name', 'public_id')->all();
    }
}
