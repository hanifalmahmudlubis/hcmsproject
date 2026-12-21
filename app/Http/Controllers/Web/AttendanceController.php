<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Attendance\Actions\AttendanceQueries;
use App\Domain\Attendance\Actions\RecordAttendance;
use App\Domain\Attendance\Enums\AttendanceStatus;
use App\Domain\Attendance\Models\Attendance;
use App\Domain\Organization\Models\OrgUnit;
use App\Http\Controllers\Concerns\ResolvesAttendanceEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\AttendanceMonthRequest;
use App\Http\Requests\Attendance\RecordAttendanceRequest;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Halaman absensi (docs/10 §4.1). Waktu absen = jam server; foto hanya lewat route ber-otorisasi. */
class AttendanceController extends Controller
{
    use ResolvesAttendanceEmployee;

    public function checkIn(Request $request, AttendanceQueries $queries): View
    {
        Gate::authorize('create', Attendance::class);
        $employee = $this->ownEmployee($request->user())->load(['workSchedule', 'workLocation']);

        return view('attendance.check-in', [
            'employee' => $employee,
            'today' => $queries->today($employee),
            'tz' => Attendance::timezoneFor($employee),
            'photoRequired' => (bool) config('hcms.attendance.photo_required'),
        ]);
    }

    public function checkInStore(RecordAttendanceRequest $request, RecordAttendance $record): RedirectResponse
    {
        return $this->record($request, fn ($employee, $input) => $record->checkIn($employee, $input), 'Check-in tercatat pukul :time.');
    }

    public function checkOutStore(RecordAttendanceRequest $request, RecordAttendance $record): RedirectResponse
    {
        return $this->record($request, fn ($employee, $input) => $record->checkOut($employee, $input), 'Check-out tercatat pukul :time.');
    }

    public function index(AttendanceMonthRequest $request, AttendanceQueries $queries): View
    {
        $employee = $this->ownEmployee($request->user());
        [$from, $to] = AttendanceQueries::monthRange($request->validated('month'));

        return view('attendance.index', [
            'month' => $from,
            'days' => $from->daysUntil($to),
            'attendances' => $queries->month($employee, $from->format('Y-m'))->keyBy(fn (Attendance $a) => $a->date->toDateString()),
            'tz' => Attendance::timezoneFor($employee),
        ]);
    }

    public function summary(AttendanceMonthRequest $request, AttendanceQueries $queries): View
    {
        $month = AttendanceQueries::monthRange($request->validated('month'))[0];
        $unit = $request->validated('org_unit_id');
        $employees = $queries->summaryEmployees($request->user(), $unit)->paginate(50)->withQueryString();

        return view('attendance.summary', [
            'month' => $month,
            'unit' => $unit,
            'employees' => $employees,
            'counts' => $queries->statusCounts($employees->pluck('id')->all(), $month->format('Y-m')),
            'statuses' => AttendanceStatus::cases(),
            'orgUnits' => OrgUnit::query()->orderBy('name')->get(['code', 'name']),
        ]);
    }

    /** "Export Excel" = CSV yang bisa dibuka Excel (FR-ATT-09). */
    public function export(AttendanceMonthRequest $request, AttendanceQueries $queries): StreamedResponse
    {
        $month = AttendanceQueries::monthRange($request->validated('month'))[0]->format('Y-m');
        $employees = $queries->summaryEmployees($request->user(), $request->validated('org_unit_id'));

        // shortcut: CSV, bukan .xlsx asli — .xlsx butuh library (mis. PhpSpreadsheet); tambah bila HR butuh format/rumus Excel.
        return response()->streamDownload(function () use ($employees, $queries, $month) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            $statuses = AttendanceStatus::cases();
            fputcsv($out, [__('NIK'), __('Nama'), ...array_map(fn ($s) => $s->label(), $statuses)]);
            $employees->chunk(500, function ($chunk) use ($out, $queries, $month, $statuses) {
                $counts = $queries->statusCounts($chunk->pluck('id')->all(), $month);
                foreach ($chunk as $e) {
                    fputcsv($out, array_map(self::csvCell(...), [$e->employee_number, $e->full_name,
                        ...array_map(fn ($s) => $counts[$e->id][$s->value] ?? 0, $statuses)]));
                }
            });
            fclose($out);
        }, "rekap-kehadiran-{$month}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Foto absen dari disk private; pemilik, atau attendance.view + dalam scope. Selain itu 404. */
    public function photo(Request $request, string $attendance, string $kind): StreamedResponse
    {
        $model = $this->visibleAttendance($request->user(), $attendance);
        $path = $kind === 'in' ? $model->check_in_photo_path : $model->check_out_photo_path;
        abort_if($path === null || ! Storage::disk(config('hcms.attendance.photo_disk'))->exists($path), 404);

        return Storage::disk(config('hcms.attendance.photo_disk'))->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Cegah CSV/formula injection: sel teks diawali = + - @ diberi prefiks ' (angka murni tidak diubah). */
    public static function csvCell(mixed $value): mixed
    {
        return is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    private function record(RecordAttendanceRequest $request, \Closure $action, string $success): RedirectResponse
    {
        $employee = $this->ownEmployee($request->user());
        Gate::authorize('create', Attendance::class);

        try {
            $attendance = $action($employee, $request->attendanceInput());
        } catch (DomainError $e) {
            $field = match ($e->errorCode) {
                'REASON_REQUIRED' => 'note',
                'PHOTO_REQUIRED' => 'photo',
                default => 'attendance',
            };

            return to_route('attendance.check-in')->withErrors([$field => $e->getMessage()])->withInput($request->only('note'));
        }

        $time = ($attendance->check_out_at ?? $attendance->check_in_at)->setTimezone($attendance->displayTimezone())->format('H:i');

        return to_route('attendance.check-in')->with('status', __($success, ['time' => $time]));
    }
}
