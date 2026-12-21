<?php

declare(strict_types=1);

namespace App\Domain\Performance\Services;

use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Models\Employee;
use App\Domain\Organization\Services\SupervisorResolver;
use App\Domain\Payroll\Models\PayrollSetting;
use App\Domain\Performance\Enums\PerformancePeriodStatus as PS;
use App\Domain\Performance\Enums\PerformanceReviewStatus as RS;
use App\Domain\Performance\Models\KpiItem;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Models\PerformanceReview;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Illuminate\Support\Facades\DB;

/** Siklus penilaian kinerja (FR-KPI). Tiap transisi mengunci baris dan menolak state salah dengan 409. */
class PerformanceService
{
    public function __construct(private readonly SupervisorResolver $supervisors, private readonly PerformanceScorer $scorer) {}

    public function openPeriod(PerformancePeriod $period, User $actor): PerformancePeriod
    {
        return DB::transaction(function () use ($period, $actor) {
            $period = $this->lockPeriod($period);
            $this->expect($period->status === PS::DRAFT, 'PERFORMANCE_PERIOD_STATE', __('Hanya periode Draf yang dapat dibuka.'));
            $period->update(['status' => PS::OPEN]);
            Employee::query()->where('status', EmployeeStatus::ACTIVE)->orderBy('id')->each(fn (Employee $e) => $this->ensureReview($period, $e));
            activity()->performedOn($period)->causedBy($actor)->event('performance.period.opened')->log('Periode kinerja dibuka');

            return $period;
        });
    }

    public function closePeriod(PerformancePeriod $period, User $actor): PerformancePeriod
    {
        return DB::transaction(function () use ($period, $actor) {
            $period = $this->lockPeriod($period);
            $this->expect($period->status === PS::OPEN, 'PERFORMANCE_PERIOD_STATE', __('Hanya periode Terbuka yang dapat ditutup.'));
            $period->update(['status' => PS::CLOSED]);
            activity()->performedOn($period)->causedBy($actor)->event('performance.period.closed')->log('Periode kinerja ditutup');

            return $period;
        });
    }

    /** Tambah review manual (mis. karyawan baru) pada periode OPEN. */
    public function addReview(PerformancePeriod $period, Employee $employee): PerformanceReview
    {
        return DB::transaction(function () use ($period, $employee) {
            $period = $this->lockPeriod($period);
            $this->expect($period->status === PS::OPEN, 'PERFORMANCE_PERIOD_STATE', __('Periode belum dibuka atau sudah ditutup.'));
            $this->expect(! $period->reviews()->where('employee_id', $employee->id)->exists(), 'PERFORMANCE_REVIEW_EXISTS', __('Karyawan sudah memiliki penilaian pada periode ini.'));

            return $this->ensureReview($period, $employee);
        });
    }

    /**
     * Atasan menetapkan KPI (bobot wajib 100) lalu review lanjut ke SELF_ASSESSMENT.
     *
     * @param  list<array{name: string, weight: string|int|float, target: string|int|float, unit: string, polarity: string}>  $items
     */
    public function setTargets(PerformanceReview $review, User $actor, array $items): PerformanceReview
    {
        return DB::transaction(function () use ($review, $actor, $items) {
            $review = $this->lockReview($review, RS::TARGET_SETTING);
            $sum = array_sum(array_map(fn ($i) => PerformanceScorer::scaled($i['weight'], 4), $items));
            if ($sum !== 1_000_000) {
                throw new DomainError('KPI_WEIGHT_INVALID', __('Total bobot KPI harus tepat 100%.'), 422, ['items' => [__('Total bobot KPI harus tepat 100%.')]]);
            }
            $review->kpiItems()->delete();
            foreach ($items as $i) {
                $review->kpiItems()->create(['name' => $i['name'], 'weight' => $i['weight'], 'target' => $i['target'], 'unit' => $i['unit'], 'polarity' => $i['polarity']]);
            }
            $review->update(['status' => RS::SELF_ASSESSMENT]);
            activity()->performedOn($review)->causedBy($actor)->event('performance.targets.set')->log('Target KPI ditetapkan');

            return $review;
        });
    }

    /** @param  list<string|int|float>  $actuals  urut sesuai item (id naik) */
    public function selfAssess(PerformanceReview $review, User $actor, array $actuals): PerformanceReview
    {
        return DB::transaction(function () use ($review, $actor, $actuals) {
            $review = $this->lockReview($review, RS::SELF_ASSESSMENT);
            $review->update(['self_score' => $this->score($review, $actuals), 'status' => RS::MANAGER_ASSESSMENT]);
            activity()->performedOn($review)->causedBy($actor)->event('performance.self_assessed')->log('Self-assessment dikirim');

            return $review;
        });
    }

    /** @param  list<string|int|float>  $actuals */
    public function managerAssess(PerformanceReview $review, User $actor, array $actuals): PerformanceReview
    {
        return DB::transaction(function () use ($review, $actor, $actuals) {
            $review = $this->lockReview($review, RS::MANAGER_ASSESSMENT);
            $review->update(['manager_score' => $this->score($review, $actuals), 'status' => RS::CALIBRATION]);
            activity()->performedOn($review)->causedBy($actor)->event('performance.manager_assessed')->log('Penilaian atasan dikirim');

            return $review;
        });
    }

    /** HR kalibrasi: final_score default = manager_score, boleh disesuaikan 0..120. Kategori dari ambang. */
    public function finalize(PerformanceReview $review, User $actor, ?string $finalScore = null): PerformanceReview
    {
        return DB::transaction(function () use ($review, $actor, $finalScore) {
            $review = $this->lockReview($review, RS::CALIBRATION);
            $final = $finalScore ?? $review->manager_score;
            $category = $this->scorer->category($final, $this->thresholds());
            $before = $review->only(['manager_score']);
            $review->update(['final_score' => $final, 'category' => $category, 'status' => RS::FINAL]);
            activity()->performedOn($review)->causedBy($actor)->event('performance.finalized')
                ->withProperties(['manager_score' => $before['manager_score'], 'final_score' => $final, 'category' => $category->value])->log('Penilaian kinerja difinalisasi');

            return $review;
        });
    }

    /** Ambang dari payroll_settings key `performance` terbaru; fallback ke bawaan. */
    public function thresholds(): array
    {
        $row = PayrollSetting::query()->where('key', 'performance')->whereDate('effective_from', '<=', now()->toDateString())
            ->orderByDesc('effective_from')->first();

        return ($row?->value['thresholds'] ?? null) ?: PerformanceScorer::DEFAULT_THRESHOLDS;
    }

    private function ensureReview(PerformancePeriod $period, Employee $employee): PerformanceReview
    {
        return PerformanceReview::query()->firstOrCreate(
            ['period_id' => $period->id, 'employee_id' => $employee->id],
            ['reviewer_id' => $this->supervisors->atasanLangsung($employee)?->id, 'status' => RS::TARGET_SETTING],
        );
    }

    /** @param  list<string|int|float>  $actuals */
    private function score(PerformanceReview $review, array $actuals): string
    {
        $items = $review->kpiItems()->orderBy('id')->get();
        if ($items->count() !== count($actuals)) {
            throw new DomainError('KPI_ACTUAL_COUNT', __('Jumlah realisasi harus sama dengan jumlah KPI.'), 422, ['actuals' => [__('Jumlah realisasi harus sama dengan jumlah KPI.')]]);
        }
        $rows = $items->values()->map(function (KpiItem $item, int $n) use ($actuals) {
            $score = $this->scorer->itemScore($item->target, $actuals[$n], $item->polarity);
            $item->update(['actual' => $actuals[$n], 'score' => $score]);

            return ['score' => $score, 'weight' => $item->weight];
        });

        return $this->scorer->total($rows);
    }

    private function lockPeriod(PerformancePeriod $period): PerformancePeriod
    {
        return PerformancePeriod::query()->lockForUpdate()->findOrFail($period->id);
    }

    /** Kunci review; periode harus OPEN dan status review sesuai, selain itu 409. */
    private function lockReview(PerformanceReview $review, RS $expected): PerformanceReview
    {
        $locked = PerformanceReview::query()->lockForUpdate()->with('period')->findOrFail($review->id);
        $this->expect($locked->period->status === PS::OPEN, 'PERFORMANCE_PERIOD_STATE', __('Periode penilaian tidak terbuka.'));
        $this->expect($locked->status === $expected, 'PERFORMANCE_REVIEW_STATE', __('Status penilaian tidak sesuai untuk aksi ini.'));

        return $locked;
    }

    private function expect(bool $ok, string $code, string $message): void
    {
        $ok || throw DomainError::conflict($code, $message);
    }
}
