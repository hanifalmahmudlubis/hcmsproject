<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Attendance\Models\Holiday;
use App\Domain\Attendance\Models\WorkLocation;
use App\Domain\Attendance\Models\WorkSchedule;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\HolidayRequest;
use App\Http\Requests\Attendance\WorkLocationRequest;
use App\Http\Requests\Attendance\WorkScheduleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Master absensi (docs/10 HR3): lokasi, jadwal, libur — attendance.manage.
 * Lokasi dinonaktifkan (is_active), tidak dihapus; jadwal tidak dihapus karena FK nullOnDelete
 * akan diam-diam melepas jadwal karyawan.
 */
class AttendanceMasterController extends Controller
{
    public function locations(): View
    {
        return $this->locationsView(null);
    }

    private function locationsView(?WorkLocation $editing): View
    {
        Gate::authorize('viewAny', WorkLocation::class);

        return view('attendance.masters.locations', [
            'locations' => WorkLocation::query()->orderBy('name')->get(),
            'editing' => $editing,
        ]);
    }

    public function locationEdit(WorkLocation $workLocation): View
    {
        return $this->locationsView($workLocation);
    }

    public function locationStore(WorkLocationRequest $request): RedirectResponse
    {
        Gate::authorize('create', WorkLocation::class);
        WorkLocation::query()->create($request->validated());

        return to_route('work-locations.index')->with('status', __('Lokasi kerja ditambahkan.'));
    }

    public function locationUpdate(WorkLocationRequest $request, WorkLocation $workLocation): RedirectResponse
    {
        Gate::authorize('update', $workLocation);
        $workLocation->update($request->validated());

        return to_route('work-locations.index')->with('status', __('Lokasi kerja diperbarui.'));
    }

    public function schedules(): View
    {
        return $this->schedulesView(null);
    }

    private function schedulesView(?WorkSchedule $editing): View
    {
        Gate::authorize('viewAny', WorkSchedule::class);

        return view('attendance.masters.schedules', [
            'schedules' => WorkSchedule::query()->orderBy('name')->get(),
            'editing' => $editing,
        ]);
    }

    public function scheduleEdit(WorkSchedule $workSchedule): View
    {
        return $this->schedulesView($workSchedule);
    }

    public function scheduleStore(WorkScheduleRequest $request): RedirectResponse
    {
        Gate::authorize('create', WorkSchedule::class);
        WorkSchedule::query()->create($request->schedule());

        return to_route('work-schedules.index')->with('status', __('Jadwal kerja ditambahkan.'));
    }

    public function scheduleUpdate(WorkScheduleRequest $request, WorkSchedule $workSchedule): RedirectResponse
    {
        Gate::authorize('update', $workSchedule);
        $workSchedule->update($request->schedule());

        return to_route('work-schedules.index')->with('status', __('Jadwal kerja diperbarui.'));
    }

    public function holidays(Request $request): View
    {
        return $this->holidaysView($request, null);
    }

    private function holidaysView(Request $request, ?Holiday $editing): View
    {
        Gate::authorize('viewAny', Holiday::class);
        $year = (int) ($request->validate(['year' => ['nullable', 'integer', 'between:2000,2100']])['year'] ?? now(config('hcms.display_timezone'))->year);

        return view('attendance.masters.holidays', [
            'holidays' => Holiday::query()->whereYear('date', $year)->orderBy('date')->get(),
            'year' => $year,
            'editing' => $editing,
        ]);
    }

    public function holidayEdit(Request $request, Holiday $holiday): View
    {
        return $this->holidaysView($request, $holiday);
    }

    public function holidayStore(HolidayRequest $request): RedirectResponse
    {
        Gate::authorize('create', Holiday::class);
        $holiday = Holiday::query()->create($request->validated());

        return to_route('holidays.index', ['year' => $holiday->date->year])->with('status', __('Hari libur ditambahkan.'));
    }

    public function holidayUpdate(HolidayRequest $request, Holiday $holiday): RedirectResponse
    {
        Gate::authorize('update', $holiday);
        $holiday->update($request->validated());

        return to_route('holidays.index', ['year' => $holiday->date->year])->with('status', __('Hari libur diperbarui.'));
    }

    public function holidayDestroy(Holiday $holiday): RedirectResponse
    {
        Gate::authorize('delete', $holiday);
        $holiday->delete();

        return to_route('holidays.index', ['year' => $holiday->date->year])->with('status', __('Hari libur dihapus.'));
    }
}
