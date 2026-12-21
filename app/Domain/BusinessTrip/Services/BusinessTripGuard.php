<?php

declare(strict_types=1);

namespace App\Domain\BusinessTrip\Services;

use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Domain\Employee\Models\Employee;
use App\Domain\Leave\Actions\SubmitLeaveRequest;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Organization\Services\SupervisorResolver;
use App\Domain\Payroll\Models\PayrollSetting;
use App\Support\Exceptions\DomainError;

/** Aturan bersama simpan/ajukan dinas: bentrok jadwal peserta & tarif uang harian (FR-BT-02). */
class BusinessTripGuard
{
    /** Status dinas yang "memakai" tanggal peserta (DRAFT tidak). */
    public const ACTIVE = ['PENDING', 'RETURNED', 'APPROVED', 'CANCEL_PENDING', 'COMPLETED'];

    public function __construct(private readonly SupervisorResolver $resolver) {}

    /** @param list<int> $employeeIds */
    public function assertFree(array $employeeIds, string $from, string $to, ?int $exceptTripId = null): void
    {
        $leave = LeaveRequest::query()->whereIn('employee_id', $employeeIds)->whereIn('status', SubmitLeaveRequest::ACTIVE)
            ->whereDate('start_date', '<=', $to)->whereDate('end_date', '>=', $from)->exists();
        if ($leave) {
            throw DomainError::conflict('BUSINESS_TRIP_OVERLAP_LEAVE', __('Ada peserta yang sedang cuti pada tanggal tersebut.'));
        }

        $trip = BusinessTrip::query()->whereIn('status', self::ACTIVE)
            ->when($exceptTripId, fn ($q) => $q->whereKeyNot($exceptTripId))
            ->whereDate('depart_date', '<=', $to)->whereDate('return_date', '>=', $from)
            ->where(fn ($q) => $q->whereIn('requester_id', $employeeIds)
                ->orWhereHas('participants', fn ($p) => $p->whereIn('employees.id', $employeeIds)))->exists();
        if ($trip) {
            throw DomainError::conflict('BUSINESS_TRIP_OVERLAP_TRIP', __('Ada peserta yang sudah memiliki perjalanan dinas pada tanggal tersebut.'));
        }
    }

    /** Uang harian per hari (rupiah) menurut zona & level jabatan utama pada tanggal berangkat; setting berlaku = effective_from terakhir ≤ tanggal. */
    public function perDiem(Employee $employee, bool $overseas, string $date): int
    {
        $missing = fn () => new DomainError('BUSINESS_TRIP_RATE_MISSING', __('Tarif uang harian dinas belum diatur.'), 422);
        $setting = PayrollSetting::query()->where('key', 'business_trip')
            ->whereDate('effective_from', '<=', $date)->orderByDesc('effective_from')->first() ?? throw $missing();
        $level = $this->resolver->primaryPosition($employee, $date)?->bod_level?->value;

        return (int) ($setting->value['per_diem'][$overseas ? 'OVERSEAS' : 'DOMESTIC'][(string) ($level ?? 'staff')] ?? throw $missing());
    }
}
