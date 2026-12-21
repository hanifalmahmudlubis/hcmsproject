<?php

declare(strict_types=1);

namespace App\Domain\Organization\Services;

use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Models\Position;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Pencari atasan berbasis jabatan (docs/03 §3). Atasan diturunkan dari parent_position,
 * bukan disimpan di karyawan, sehingga pergantian pejabat otomatis berlaku untuk bawahan.
 */
class SupervisorResolver
{
    /** Batas pendakian pohon jabatan — pengaman bila data parent membentuk siklus. */
    private const MAX_DEPTH = 32;

    /** Atasan langsung pada tanggal tertentu; null bila puncak hierarki (Dirut). */
    public function atasanLangsung(Employee $employee, DateTimeInterface|string|null $date = null): ?Employee
    {
        $date = $this->day($date);

        if ($employee->supervisor_override_id) {
            $override = Employee::query()->whereKey($employee->supervisor_override_id)
                ->where('status', EmployeeStatus::ACTIVE)->first();
            if ($override && ! $override->is($employee)) {
                return $override;
            }
        }

        $position = $this->primaryPosition($employee, $date);

        return $position ? $this->firstHolderAbove($position, $employee, $date, null) : null;
    }

    /**
     * Pemegang jabatan pada level BOD-n di atas karyawan (docs/03 §3).
     * Jabatan kosong → naik lagi; level yang dilompati struktur → jabatan pertama dengan level ≤ n.
     */
    public function atasanPadaLevel(Employee $employee, int $bodLevel, DateTimeInterface|string|null $date = null): ?Employee
    {
        $date = $this->day($date);
        $position = $this->primaryPosition($employee, $date);

        return $position ? $this->firstHolderAbove($position, $employee, $date, $bodLevel) : null;
    }

    /** Jabatan utama aktif: is_primary dulu, lalu DEFINITIF sebelum PLT/PJS. */
    public function primaryPosition(Employee $employee, DateTimeInterface|string|null $date = null): ?Position
    {
        return EmployeeAssignment::query()
            ->where('employee_id', $employee->id)
            ->activeOn($this->day($date))
            ->with('position')
            ->orderByDesc('is_primary')
            ->orderByRaw($this->typeOrder())
            ->orderByDesc('effective_from')
            ->first()?->position;
    }

    /** Pemegang jabatan pada tanggal: DEFINITIF, lalu PLT/PJS; hanya karyawan aktif. */
    public function holderOf(Position $position, DateTimeInterface|string|null $date = null, ?Employee $except = null): ?Employee
    {
        return EmployeeAssignment::query()
            ->where('position_id', $position->id)
            ->activeOn($this->day($date))
            ->whereHas('employee', fn ($q) => $q->where('status', EmployeeStatus::ACTIVE)
                ->when($except, fn ($q) => $q->whereKeyNot($except->id)))
            ->with('employee')
            ->orderByRaw($this->typeOrder())
            ->orderByDesc('effective_from')
            ->first()?->employee;
    }

    private function firstHolderAbove(Position $start, Employee $self, string $date, ?int $maxLevel): ?Employee
    {
        $position = $start;
        $seen = [$start->id => true];

        for ($i = 0; $i < self::MAX_DEPTH; $i++) {
            $position = $position->parent_position_id ? Position::query()->find($position->parent_position_id) : null;
            if (! $position || isset($seen[$position->id])) {
                return null;
            }
            $seen[$position->id] = true;

            if ($maxLevel !== null && ($position->bod_level === null || $position->bod_level->value > $maxLevel)) {
                continue;
            }

            // Rangkap Plt: pemegang = diri sendiri → lewati, naik.
            if ($holder = $this->holderOf($position, $date, $self)) {
                return $holder;
            }
        }

        return null;
    }

    private function typeOrder(): string
    {
        return "CASE type WHEN 'DEFINITIF' THEN 0 WHEN 'PLT' THEN 1 ELSE 2 END";
    }

    private function day(DateTimeInterface|string|null $date): string
    {
        return CarbonImmutable::parse($date ?? 'today', config('hcms.display_timezone'))->toDateString();
    }
}
