<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Services;

use App\Domain\Employee\Models\Employee;
use App\Domain\Payroll\Calculators\PayrollCalculator;
use App\Domain\Payroll\Enums\PayrollRunStatus as S;
use App\Domain\Payroll\Enums\PayrollRunType;
use App\Domain\Payroll\Jobs\GeneratePayslip;
use App\Domain\Payroll\Models\AnnualAllowancePayment;
use App\Domain\Payroll\Models\EmployeeLoan;
use App\Domain\Payroll\Models\PayrollItem;
use App\Domain\Payroll\Models\PayrollItemLine;
use App\Domain\Payroll\Models\PayrollPeriod;
use App\Domain\Payroll\Models\PayrollRun;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Siklus payroll run (docs/05 §2): DRAFT → CALCULATED ⇄ (recalculate) → REVIEWED → LOCKED → PUBLISHED.
 * Semua transisi mengunci baris run (FOR UPDATE). LOCKED/PUBLISHED immutable → 409.
 * Efek samping hanya saat LOCK: cicilan pinjaman berkurang & T_DIK dicatat (guard 1×/tahun).
 */
class PayrollRunService
{
    public function __construct(private readonly PayrollInputLoader $loader, private readonly PayrollCalculator $calculator) {}

    public function createPeriod(int $year, int $month): PayrollPeriod
    {
        $start = CarbonImmutable::create($year, $month, 1);
        $prev = $start->subMonthNoOverflow();
        try {
            // transaction() bersarang = savepoint, agar unique violation tidak membatalkan transaksi pemanggil.
            return DB::transaction(fn () => PayrollPeriod::query()->create([
                'year' => $year, 'month' => $month, 'start_date' => $start, 'end_date' => $start->endOfMonth(),
                'cutoff_start' => $prev->setDay(min((int) config('hcms.payroll.cutoff_start_day'), $prev->daysInMonth)),
                'cutoff_end' => $start->setDay(min((int) config('hcms.payroll.cutoff_end_day'), $start->daysInMonth)),
            ]));
        } catch (UniqueConstraintViolationException) {
            throw DomainError::conflict('PAYROLL_PERIOD_EXISTS', __('Periode :m/:y sudah ada.', ['m' => $month, 'y' => $year]));
        }
    }

    public function createRun(PayrollPeriod $period, PayrollRunType $type, User $actor): PayrollRun
    {
        return DB::transaction(function () use ($period, $type, $actor) {
            PayrollPeriod::query()->whereKey($period->id)->lockForUpdate()->first();
            if (in_array($type, [PayrollRunType::REGULAR, PayrollRunType::THR], true) && $period->runs()->where('type', $type)->exists()) {
                throw DomainError::conflict('PAYROLL_RUN_EXISTS', $type === PayrollRunType::THR ? __('Run THR untuk periode ini sudah ada.') : __('Run reguler untuk periode ini sudah ada.'));
            }
            $run = PayrollRun::query()->create(['period_id' => $period->id, 'type' => $type, 'status' => S::DRAFT]);
            $this->audit($run, $actor, 'payroll.run_created');

            return $run;
        });
    }

    /** Hitung (ulang) seluruh karyawan aktif periode. Item lama dihapus & dibuat ulang. */
    public function calculate(PayrollRun $run, ?User $actor = null): PayrollRun
    {
        return DB::transaction(function () use ($run, $actor) {
            $run = $this->lockRun($run, [S::DRAFT, S::CALCULATED]);
            $period = $run->period;
            $ids = $this->loader->componentIds($period);

            PayrollItem::query()->where('run_id', $run->id)->delete(); // lines ikut (cascade)

            Employee::query()->with('workSchedule')
                ->whereDate('join_date', '<=', $period->end_date)
                ->where(fn ($q) => $q->where('status', 'ACTIVE')->orWhereDate('end_date', '>=', $period->start_date))
                ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $period->start_date))
                ->chunkById(200, function ($employees) use ($run, $period, $ids) {
                    $lines = [];
                    foreach ($employees as $employee) {
                        $input = $this->loader->load($period, $employee, $run->id, $run->type->value);
                        if ($run->type === PayrollRunType::THR) {
                            $input['thr']['regular'] = $this->regularTax($period, $employee);
                        }
                        $calc = $this->calculator->calculate($input);
                        if ($run->type === PayrollRunType::THR && $calc->amount('THR') === 0) {
                            continue; // masa kerja < 1 bulan: tidak dibuat item
                        }
                        $totals = $calc->meta['totals'];
                        if ($input['basic_salary'] === 0) {
                            $calc->meta['flags'][] = 'NO_SALARY';
                        }
                        $item = PayrollItem::query()->create([
                            'run_id' => $run->id, 'employee_id' => $employee->id, 'gross' => $totals['gross'],
                            'total_deduction' => $totals['total_deduction'], 'take_home_pay' => $totals['take_home_pay'],
                            'pph21' => $calc->amount('PPH21'), 'calculation_snapshot' => ['input' => $input, 'meta' => $calc->meta],
                        ]);
                        $now = now();
                        foreach ($calc->lines as $code => $line) {
                            if ($line['amount'] === 0 || ! isset($ids[$code])) {
                                continue;
                            }
                            $lines[] = ['payroll_item_id' => $item->id, 'component_id' => $ids[$code], 'amount' => $line['amount'],
                                'quantity' => $line['quantity'] !== null && is_numeric($line['quantity']) ? $line['quantity'] : null,
                                'note' => $line['note'] ?? ($line['quantity'] !== null && ! is_numeric($line['quantity']) ? $line['quantity'] : null),
                                'created_at' => $now, 'updated_at' => $now];
                        }
                    }
                    foreach (array_chunk($lines, 1000) as $chunk) {
                        PayrollItemLine::query()->insert($chunk);
                    }
                });

            $run->update(['status' => S::CALCULATED, 'calculated_at' => now(), 'progress' => 100]);
            $this->audit($run, $actor, 'payroll.run_calculated', ['items' => $run->items()->count()]);

            return $run;
        });
    }

    /**
     * Bruto & PPh 21 reguler periode untuk selisih TER THR: pakai item run REGULAR periode ini bila ada (apa pun statusnya),
     * jika belum ada dihitung sekarang dengan loader+kalkulator reguler. TODO(verify): run reguler yang dihitung ulang setelah THR → hitung ulang THR.
     *
     * @return array{bruto: int, pph21: int, source: string}
     */
    private function regularTax(PayrollPeriod $period, Employee $employee): array
    {
        $item = PayrollItem::query()->where('employee_id', $employee->id)
            ->whereHas('run', fn ($q) => $q->where('period_id', $period->id)->where('type', PayrollRunType::REGULAR))->latest('id')->first();
        if ($item) {
            return ['bruto' => (int) ($item->calculation_snapshot['meta']['tax']['bruto'] ?? 0), 'pph21' => $item->pph21, 'source' => 'RUN'];
        }
        $calc = $this->calculator->calculate($this->loader->load($period, $employee));

        return ['bruto' => (int) ($calc->meta['tax']['bruto'] ?? 0), 'pph21' => $calc->amount('PPH21'), 'source' => 'ESTIMATE'];
    }

    public function review(PayrollRun $run, User $actor): PayrollRun
    {
        return $this->transition($run, [S::CALCULATED], S::REVIEWED, $actor, 'payroll.run_reviewed');
    }

    /** REVIEWED → CALCULATED (dikembalikan untuk diperbaiki). */
    public function reopen(PayrollRun $run, User $actor): PayrollRun
    {
        return $this->transition($run, [S::REVIEWED], S::CALCULATED, $actor, 'payroll.run_reopened');
    }

    public function lock(PayrollRun $run, User $actor): PayrollRun
    {
        return DB::transaction(function () use ($run, $actor) {
            $run = $this->lockRun($run, [S::REVIEWED]);
            PayrollPeriod::query()->whereKey($run->period_id)->lockForUpdate()->first(); // serialisasi dgn adjustment baru ke periode ini
            $negative = $run->items()->where('take_home_pay', '<', 0)->count();
            if ($negative > 0) {
                throw new DomainError('PAYROLL_NEGATIVE_THP', __(':n karyawan ber-THP negatif; perbaiki sebelum dikunci.', ['n' => $negative]));
            }

            $tDik = $this->loader->componentIds($run->period)['T_DIK'] ?? null;
            foreach ($run->items()->get(['id', 'employee_id', 'calculation_snapshot']) as $item) {
                foreach ($item->calculation_snapshot['meta']['loans'] ?? [] as $loanId => $amount) {
                    $loan = EmployeeLoan::query()->whereKey($loanId)->lockForUpdate()->firstOrFail();
                    $loan->update(['remaining' => max(0, $loan->remaining - (int) $amount)]);
                }
            }
            if ($tDik) {
                $paid = $run->items()->whereHas('lines', fn ($q) => $q->where('component_id', $tDik))->get(['id', 'employee_id']);
                try {
                    foreach ($paid as $item) {
                        AnnualAllowancePayment::query()->create(['employee_id' => $item->employee_id, 'year' => $run->period->year,
                            'component_id' => $tDik, 'payroll_item_id' => $item->id]);
                    }
                } catch (UniqueConstraintViolationException) {
                    throw DomainError::conflict('PAYROLL_ANNUAL_ALLOWANCE_PAID', __('Tunjangan pendidikan sudah dibayar tahun ini; hitung ulang run.'));
                }
            }

            $run->update(['status' => S::LOCKED, 'locked_by' => $actor->id, 'locked_at' => now()]);
            $this->audit($run, $actor, 'payroll.run_locked');

            return $run;
        });
    }

    /** LOCKED → PUBLISHED. Slip PDF + notifikasi dibuat oleh job per item setelah transaksi commit. */
    public function publish(PayrollRun $run, User $actor): PayrollRun
    {
        $run = DB::transaction(function () use ($run, $actor) {
            $run = $this->lockRun($run, [S::LOCKED]);
            $negative = $run->items()->where('take_home_pay', '<', 0)->count();
            if ($negative > 0) {
                throw new DomainError('PAYROLL_NEGATIVE_THP', __(':n karyawan ber-THP negatif; tidak bisa dipublikasi.', ['n' => $negative]));
            }
            $run->update(['status' => S::PUBLISHED, 'published_at' => now()]);
            $this->audit($run, $actor, 'payroll.run_published');

            return $run;
        });

        $run->items()->select('id')->chunkById(500, function ($items) {
            foreach ($items as $item) {
                GeneratePayslip::dispatch($item->id);
            }
        });

        return $run;
    }

    /** @param list<S> $from */
    private function transition(PayrollRun $run, array $from, S $to, User $actor, string $event): PayrollRun
    {
        return DB::transaction(function () use ($run, $from, $to, $actor, $event) {
            $run = $this->lockRun($run, $from);
            $run->update(['status' => $to]);
            $this->audit($run, $actor, $event);

            return $run;
        });
    }

    /** @param list<S> $allowed */
    private function lockRun(PayrollRun $run, array $allowed): PayrollRun
    {
        $locked = PayrollRun::query()->with('period')->whereKey($run->id)->lockForUpdate()->firstOrFail();
        if (in_array($locked->status, [S::LOCKED, S::PUBLISHED], true) && ! in_array($locked->status, $allowed, true)) {
            throw DomainError::conflict('PAYROLL_RUN_LOCKED', __('Run payroll sudah dikunci dan tidak bisa diubah.'));
        }
        if (! in_array($locked->status, $allowed, true)) {
            throw DomainError::conflict('PAYROLL_RUN_INVALID_STATE', __('Aksi tidak valid untuk status run :s.', ['s' => $locked->status->value]));
        }

        return $locked;
    }

    /** @param array<string, mixed> $properties */
    private function audit(PayrollRun $run, ?User $actor, string $event, array $properties = []): void
    {
        activity()->performedOn($run)->causedBy($actor)->event($event)
            ->withProperties($properties + ['status' => $run->status->value])->log($event);
    }
}
