<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Domain\Employee\Models\Employee;
use App\Domain\Organization\Models\OrgUnit;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Laporan dinas per unit & periode (FR-BT-06): business_trip.manage = semua; business_trip.view = scope Employee::visibleTo. Draf tidak ikut. */
class BusinessTripReportController extends Controller
{
    public function index(Request $request): View
    {
        [$query, $from, $to] = $this->query($request);

        return view('business-trips.report', [
            'trips' => $query->paginate(50)->withQueryString(), 'from' => $from, 'to' => $to,
            'unit' => $request->query('org_unit_id'), 'units' => OrgUnit::query()->orderBy('name')->pluck('name', 'code')->all(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$query, $from, $to] = $this->query($request);

        // shortcut: CSV, bukan .xlsx asli — .xlsx butuh library; tambah bila keuangan butuh format/rumus Excel.
        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, [__('Pemohon'), __('Unit'), __('Tujuan'), __('Luar negeri'), __('Berangkat'), __('Pulang'), __('Peserta'), __('Anggaran'), __('Uang muka'), __('Realisasi'), __('Selisih'), __('Status')]);
            $query->chunk(500, function ($trips) use ($out) {
                foreach ($trips as $t) {
                    fputcsv($out, array_map(AttendanceController::csvCell(...), [
                        $t->employee->full_name, self::unitName($t), $t->destination, $t->is_overseas ? __('Ya') : __('Tidak'),
                        $t->depart_date->toDateString(), $t->return_date->toDateString(), $t->participants_count,
                        $t->total_budget, $t->advance_amount, $t->realized_amount, $t->realized_amount === null ? null : $t->realized_amount - $t->advance_amount, $t->status->value,
                    ]));
                }
            });
            fclose($out);
        }, "laporan-dinas-{$from}-{$to}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function unitName(BusinessTrip $trip): string
    {
        $on = $trip->depart_date->toDateString();
        $assignment = $trip->employee->assignments->filter(fn ($a) => $a->effective_from->toDateString() <= $on && ($a->effective_to === null || $a->effective_to->toDateString() >= $on))
            ->sortByDesc('is_primary')->first();

        return $assignment?->position?->orgUnit?->name ?? '—';
    }

    /** @return array{0: Builder<BusinessTrip>, 1: string, 2: string} */
    private function query(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'org_unit_id' => ['nullable', 'string', 'max:50'],
        ]);
        $today = now(config('hcms.display_timezone'));
        $from = $data['from'] ?? $today->startOfMonth()->toDateString();
        $to = $data['to'] ?? $today->endOfMonth()->toDateString();
        $user = $request->user();
        $today = $today->toDateString();

        $query = BusinessTrip::query()->with(['employee:id,public_id,full_name', 'employee.assignments.position.orgUnit'])->withCount('participants')
            ->where('status', '!=', 'DRAFT')->whereBetween('depart_date', [$from, $to])
            ->when(! $user->can('business_trip.manage'), fn (Builder $q) => $q->whereIn('requester_id', Employee::query()->visibleTo($user)->select('employees.id')))
            ->when($data['org_unit_id'] ?? null, fn (Builder $q, string $code) => $q->whereHas('employee.assignments', fn (Builder $a) => $a->activeOn($today)
                ->whereHas('position.orgUnit', fn (Builder $u) => $u->where('code', $code))))
            ->orderBy('depart_date')->orderBy('id');

        return [$query, $from, $to];
    }
}
