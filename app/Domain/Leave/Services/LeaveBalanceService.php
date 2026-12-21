<?php

declare(strict_types=1);

namespace App\Domain\Leave\Services;

use App\Domain\Employee\Models\Employee;
use App\Domain\Leave\Models\LeaveBalance;
use App\Domain\Leave\Models\LeaveType;
use Carbon\CarbonImmutable;

/**
 * Saldo cuti per (karyawan, jenis, tahun). Baris dibuat malas saat pertama dibutuhkan.
 * Selalu panggil di dalam transaksi: baris dikunci FOR UPDATE (TC-LV-02: dua pengajuan bersamaan).
 */
class LeaveBalanceService
{
    /** $on = tanggal pemakaian; hak yang baru terpenuhi di tengah tahun dinaikkan saat itu (tidak pernah diturunkan). */
    public function lock(Employee $employee, LeaveType $type, int $year, CarbonImmutable|string|null $on = null): LeaveBalance
    {
        $on = CarbonImmutable::parse($on ?? "$year-12-31");
        LeaveBalance::query()->firstOrCreate(
            ['employee_id' => $employee->id, 'leave_type_id' => $type->id, 'year' => $year],
            ['entitled' => $this->entitlement($employee, $type, $on)],
        );

        $balance = LeaveBalance::query()->where('employee_id', $employee->id)->where('leave_type_id', $type->id)
            ->where('year', $year)->lockForUpdate()->firstOrFail();
        if ($balance->entitled < ($entitled = $this->entitlement($employee, $type, $on))) {
            $balance->update(['entitled' => $entitled]);
        }

        return $balance;
    }

    /** Saldo yang masih bisa dipakai pada tanggal $on (carry-over hangus setelah expires_at). */
    public function available(LeaveBalance $balance, CarbonImmutable|string|null $on = null): int
    {
        $on = CarbonImmutable::parse($on ?? 'today');
        $carried = $balance->expires_at && $on->greaterThan($balance->expires_at) ? 0 : $balance->carried_over;

        return max(0, $balance->entitled + $carried - $balance->used - $balance->reserved);
    }

    /** Hak tahunan pada tanggal $on: kuota jenis bila masa kerja ≥ N bulan (FR-LV-03). */
    public function entitlement(Employee $employee, LeaveType $type, CarbonImmutable $on): int
    {
        if (! $type->annual_quota || ! $employee->join_date) {
            return 0;
        }
        $eligibleFrom = $employee->join_date->addMonths((int) config('hcms.leave.annual_eligibility_months'));

        // shortcut: hak penuh begitu syarat masa kerja tercapai (tanpa pro-rata); ubah bila kebijakan pro-rata.
        return $eligibleFrom->lessThanOrEqualTo($on) ? (int) $type->annual_quota : 0;
    }

    /**
     * Tutup tahun: buat saldo tahun berikutnya dengan carry-over (maks config) yang hangus pada tanggal config.
     * Idempotent: saldo tahun tujuan yang sudah ada tidak diubah.
     */
    public function rollover(LeaveBalance $previous, Employee $employee, LeaveType $type): LeaveBalance
    {
        $year = $previous->year + 1;
        $carry = min((int) config('hcms.leave.carry_over_max_days'), $this->available($previous, "{$previous->year}-12-31"));

        return LeaveBalance::query()->firstOrCreate(
            ['employee_id' => $employee->id, 'leave_type_id' => $type->id, 'year' => $year],
            [
                'entitled' => $this->entitlement($employee, $type, CarbonImmutable::create($year, 12, 31)),
                'carried_over' => $carry,
                'expires_at' => $carry > 0 ? "$year-".config('hcms.leave.carry_over_expires') : null,
            ],
        );
    }
}
