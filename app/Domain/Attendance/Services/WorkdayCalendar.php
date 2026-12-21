<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Services;

use App\Domain\Attendance\Models\Holiday;
use App\Domain\Attendance\Models\WorkSchedule;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

/**
 * SATU-SATUNYA sumber hitung hari kerja (rules/attendance.md): jadwal (work_days ISO 1–7) + kalender libur.
 * Tanpa jadwal → default Senin–Jumat.
 */
class WorkdayCalendar
{
    private const DEFAULT_DAYS = [1, 2, 3, 4, 5];

    /** @var array<string, true>|null */
    private ?array $holidays = null;

    public function isHoliday(CarbonImmutable|string $date): bool
    {
        return isset($this->holidays()[CarbonImmutable::parse($date)->toDateString()]);
    }

    public function isWorkday(?WorkSchedule $schedule, CarbonImmutable|string $date): bool
    {
        $date = CarbonImmutable::parse($date);

        return in_array($date->isoWeekday(), array_map('intval', $schedule?->work_days ?? self::DEFAULT_DAYS), true)
            && ! $this->isHoliday($date);
    }

    /** Jumlah hari kerja inklusif [from, to]. */
    public function countWorkdays(?WorkSchedule $schedule, CarbonImmutable|string $from, CarbonImmutable|string $to): int
    {
        $count = 0;
        foreach (CarbonPeriod::create(CarbonImmutable::parse($from), CarbonImmutable::parse($to)) as $day) {
            $count += $this->isWorkday($schedule, CarbonImmutable::parse($day)) ? 1 : 0;
        }

        return $count;
    }

    /** @return array<string, true> */
    private function holidays(): array
    {
        // shortcut: semua libur dimuat sekali per instance (puluhan baris/tahun); tambah filter rentang bila tabel membesar.
        return $this->holidays ??= Holiday::query()->pluck('date')
            ->mapWithKeys(fn ($d) => [CarbonImmutable::parse($d)->toDateString() => true])->all();
    }
}
