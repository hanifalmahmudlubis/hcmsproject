<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Services;

use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Services\WorkdayCalendar;
use App\Domain\Employee\Models\Employee;
use App\Domain\Organization\Services\SupervisorResolver;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Domain\Payroll\Models\AnnualAllowancePayment;
use App\Domain\Payroll\Models\EmployeeLoan;
use App\Domain\Payroll\Models\OvertimeRule;
use App\Domain\Payroll\Models\PayrollAdjustment;
use App\Domain\Payroll\Models\PayrollComponent;
use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Models\PayrollPeriod;
use App\Domain\Payroll\Models\PayrollSetting;
use App\Domain\Payroll\Models\PtkpAmount;
use App\Domain\Payroll\Models\TaxProgressiveRate;
use App\Domain\Payroll\Models\TaxTerRate;
use App\Domain\Performance\Models\PerformanceReview;
use App\Support\Exceptions\DomainError;
use Carbon\CarbonImmutable;

/**
 * Menyiapkan input kalkulasi (docs/05 §5 langkah 1) — satu-satunya tempat query untuk payroll.
 * Hasilnya array murni yang disimpan utuh di `calculation_snapshot.input` (deterministik & bisa diaudit).
 * Tarif memakai nilai yang berlaku pada akhir periode (docs/05 §1.3).
 */
class PayrollInputLoader
{
    /** @var array<string, mixed>|null cache tarif per periode */
    private ?array $shared = null;

    private ?int $sharedPeriodId = null;

    public function __construct(private readonly WorkdayCalendar $calendar, private readonly SupervisorResolver $resolver) {}

    /** @return array<string, mixed> */
    public function load(PayrollPeriod $period, Employee $employee, ?int $excludeRunId = null, string $runType = 'REGULAR'): array
    {
        $shared = $this->shared($period);
        $start = $period->start_date;
        $end = $period->end_date;
        $cutoff = [$period->cutoff_start->toDateString(), $period->cutoff_end->toDateString()];

        $activeFrom = $employee->join_date && $employee->join_date->greaterThan($start) ? $employee->join_date : $start;
        $activeTo = $employee->end_date && $employee->end_date->lessThan($end) ? $employee->end_date : $end;
        $schedule = $employee->workSchedule;

        $position = $this->resolver->primaryPosition($employee, $end);
        $position?->loadMissing('grade');
        $ptkp = $employee->ptkp_status?->value ?? 'TK/0';
        $terCategory = $shared['settings']['tax']['ter_category'][$ptkp] ?? 'A';

        $ytd = PayrollItem::query()->where('employee_id', $employee->id)
            ->whereHas('run', fn ($q) => $q->whereIn('status', ['LOCKED', 'PUBLISHED'])->when($excludeRunId, fn ($r) => $r->whereKeyNot($excludeRunId))
                ->where(fn ($w) => $w->whereHas('period', fn ($p) => $p->where('year', $period->year)->where('month', '<', $period->month))
                    // run THR LOCKED di periode yang sama ikut YTD run reguler (pajak masa terakhir Desember).
                    ->when($runType === 'REGULAR', fn ($o) => $o->orWhere(fn ($t) => $t->where('type', 'THR')->where('period_id', $period->id)))))
            ->get(['pph21', 'calculation_snapshot']);

        return [
            'run_type' => $runType,
            'thr' => $runType === 'THR' ? $this->thr($employee, $shared['settings']['thr']['reference_date'] ?? $end->toDateString()) : null,
            'period' => ['id' => $period->id, 'year' => $period->year, 'month' => $period->month,
                'start' => $start->toDateString(), 'end' => $end->toDateString(), 'cutoff_start' => $cutoff[0], 'cutoff_end' => $cutoff[1]],
            'employee' => ['id' => $employee->id, 'ptkp_status' => $ptkp,
                'join_date' => $employee->join_date?->toDateString(), 'end_date' => $employee->end_date?->toDateString()],
            'basic_salary' => (int) ($employee->salaries()->whereDate('effective_from', '<=', $end)->orderByDesc('effective_from')->value('basic_salary') ?? 0),
            'workdays' => [
                'period' => $this->calendar->countWorkdays($schedule, $start, $end),
                'active' => $activeFrom->greaterThan($activeTo) ? 0 : $this->calendar->countWorkdays($schedule, $activeFrom, $activeTo),
            ],
            'position' => $position ? ['code' => $position->code, 'bod_level' => $position->bod_level?->value,
                'is_structural' => (bool) $position->is_structural, 'overtime_eligible' => (bool) $position->overtime_eligible] : null,
            'tukin_base' => (int) ($position?->grade?->tukin_base_amount ?? 0),
            'kpi_category' => PerformanceReview::query()->join('performance_periods as pp', 'pp.id', '=', 'performance_reviews.period_id')
                ->where('performance_reviews.employee_id', $employee->id)->where('performance_reviews.status', 'FINAL')
                ->whereNotNull('performance_reviews.category')->whereDate('pp.end_date', '<=', $end)
                ->orderByDesc('pp.end_date')->value('performance_reviews.category')?->value, // model cast → enum
            'alpha_days' => Attendance::query()->where('employee_id', $employee->id)->where('status', 'ALPHA')
                ->whereBetween('date', [max($cutoff[0], $activeFrom->toDateString()), $cutoff[1]])->count(),
            'children' => $employee->familyMembers()->where('relation', 'CHILD')->orderBy('birth_date')->get()
                ->map(fn ($c) => ['birth_date' => $c->birth_date?->toDateString(), 'education_level' => $c->education_level?->value,
                    'is_dependent' => (bool) $c->is_dependent, 'is_married' => (bool) $c->is_married, 'is_working' => (bool) $c->is_working])->all(),
            'education_paid_this_year' => AnnualAllowancePayment::query()->where('employee_id', $employee->id)
                ->where('year', $period->year)->where('component_id', $shared['component_ids']['T_DIK'] ?? 0)->exists(),
            'overtime' => OvertimeRequest::query()->where('employee_id', $employee->id)->where('status', 'APPROVED')
                ->whereBetween('date', $cutoff)->where('actual_minutes', '>', 0)->orderBy('date')->get()
                ->map(fn ($o) => ['date' => $o->date->toDateString(), 'minutes' => $o->actual_minutes, 'day_type' => $o->is_holiday ? 'REST_DAY' : 'WORKDAY'])->all(),
            'adjustments' => PayrollAdjustment::query()->with('component:id,code')->where('employee_id', $employee->id)
                ->where('target_period_id', $period->id)->orderBy('id')->get()
                ->map(fn ($a) => ['id' => $a->id, 'component' => $a->component->code, 'amount' => $a->amount])->all(),
            'loans' => EmployeeLoan::query()->where('employee_id', $employee->id)->where('remaining', '>', 0)
                ->whereHas('startPeriod', fn ($q) => $q->where(fn ($w) => $w->where('year', '<', $period->year)
                    ->orWhere(fn ($m) => $m->where('year', $period->year)->where('month', '<=', $period->month))))
                ->orderBy('id')->get()->map(fn ($l) => ['id' => $l->id, 'installment' => $l->installment, 'remaining' => $l->remaining])->all(),
            'final_period' => $period->month === 12 || ($employee->end_date !== null && $employee->end_date->betweenIncluded($start, $end)),
            'ytd' => [
                'bruto' => (int) $ytd->sum(fn ($i) => $i->calculation_snapshot['meta']['tax']['bruto'] ?? 0),
                'pph21' => (int) $ytd->sum('pph21'),
                'pension' => (int) $ytd->sum(fn ($i) => $i->calculation_snapshot['meta']['tax']['pension'] ?? 0),
            ],
            'components' => $shared['components'],
            'settings' => $shared['settings'],
            'overtime_rules' => $shared['overtime_rules'],
            'tax_tables' => ['ter_category' => $terCategory, 'ter' => $shared['ter'][$terCategory] ?? [],
                'ptkp' => $shared['ptkp'][$ptkp] ?? 0, 'progressive' => $shared['progressive']],
        ];
    }

    /** Masa kerja penuh (bulan) pada tanggal acuan THR; 0 bila belum bergabung. @return array{reference_date: string, months: int} */
    private function thr(Employee $employee, string $reference): array
    {
        $ref = CarbonImmutable::parse($reference);
        $join = $employee->join_date;
        $months = $join === null || $join->greaterThan($ref) ? 0
            : ($ref->year - $join->year) * 12 + $ref->month - $join->month - ($ref->day < $join->day ? 1 : 0);

        return ['reference_date' => $ref->toDateString(), 'months' => max(0, $months)];
    }

    /** Komponen aktif → id (untuk menulis payroll_item_lines). @return array<string, int> */
    public function componentIds(PayrollPeriod $period): array
    {
        return $this->shared($period)['component_ids'];
    }

    /** @return array<string, mixed> */
    private function shared(PayrollPeriod $period): array
    {
        if ($this->shared !== null && $this->sharedPeriodId === $period->id) {
            return $this->shared;
        }
        $on = $period->end_date->toDateString();
        $latest = fn ($query) => $query->whereDate('effective_from', '<=', $on)->max('effective_from');

        $settings = [];
        foreach (PayrollSetting::query()->whereDate('effective_from', '<=', $on)->orderBy('effective_from')->get() as $row) {
            $settings[$row->key] = $row->value; // baris terakhir per key = yang berlaku
        }
        foreach (['bpjs', 'allowance', 'tukin', 'overtime', 'tax'] as $key) {
            if (! isset($settings[$key])) {
                throw new DomainError('PAYROLL_SETTING_MISSING', __('Pengaturan payroll ":key" belum ada untuk periode ini.', ['key' => $key]));
            }
        }

        $terFrom = $latest(TaxTerRate::query());
        $progFrom = $latest(TaxProgressiveRate::query());
        $otFrom = $latest(OvertimeRule::query());
        $ptkp = [];
        foreach (PtkpAmount::query()->whereDate('effective_from', '<=', $on)->orderBy('effective_from')->get() as $row) {
            $ptkp[$row->status->value] = (int) $row->amount;
        }
        $components = PayrollComponent::query()->where('is_active', true)->orderBy('sort_order')->get();

        $this->sharedPeriodId = $period->id;

        return $this->shared = [
            'settings' => $settings,
            'components' => $components->mapWithKeys(fn ($c) => [$c->code => ['kind' => $c->kind->value, 'is_taxable' => (bool) $c->is_taxable]])->all(),
            'component_ids' => $components->pluck('id', 'code')->all(),
            'ptkp' => $ptkp,
            'ter' => TaxTerRate::query()->whereDate('effective_from', $terFrom ?? '1900-01-01')->orderBy('min_income')->get()
                ->groupBy(fn ($r) => $r->category->value)->map(fn ($rows) => $rows->map(fn ($r) => [(int) $r->min_income, $r->max_income === null ? null : (int) $r->max_income, (string) $r->rate])->all())->all(),
            'progressive' => TaxProgressiveRate::query()->whereDate('effective_from', $progFrom ?? '1900-01-01')->orderBy('min_pkp')->get()
                ->map(fn ($r) => [(int) $r->min_pkp, $r->max_pkp === null ? null : (int) $r->max_pkp, (string) $r->rate])->all(),
            'overtime_rules' => OvertimeRule::query()->whereDate('effective_from', $otFrom ?? '1900-01-01')->orderBy('hour_from')->get()
                ->groupBy(fn ($r) => $r->day_type->value)->map(fn ($rows) => $rows->map(fn ($r) => [(int) $r->hour_from, (int) $r->hour_to, (string) $r->multiplier])->all())->all(),
        ];
    }
}
