<?php

declare(strict_types=1);

namespace App\Domain\Leave\Actions;

use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Attendance\Services\WorkdayCalendar;
use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Domain\Employee\Models\Employee;
use App\Domain\Leave\Enums\LeaveRequestStatus as St;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Leave\Models\LeaveType;
use App\Domain\Leave\Services\LeaveBalanceService;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Ajukan cuti (FR-LV-04/05/08). Satu transaksi: validasi → hitung hari kerja → reserve saldo (baris dikunci) → mulai approval.
 */
class SubmitLeaveRequest
{
    /** Status yang "memakai" tanggal: dipakai cek overlap. */
    public const ACTIVE = [St::PENDING, St::RETURNED, St::APPROVED, St::CANCEL_PENDING];

    public function __construct(
        private readonly ApprovalService $approvals,
        private readonly LeaveBalanceService $balances,
        private readonly WorkdayCalendar $calendar,
    ) {}

    /** @param array{leave_type_id: int, start_date: string, end_date: string, reason: string, attachment_path?: ?string} $data */
    public function handle(Employee $employee, User $actor, array $data): LeaveRequest
    {
        $type = LeaveType::query()->findOrFail($data['leave_type_id']);
        $start = CarbonImmutable::parse($data['start_date']);
        $end = CarbonImmutable::parse($data['end_date']);

        $fail = fn (string $code, string $msg, string $field = 'start_date') => new DomainError($code, $msg, 422, [$field => [$msg]]);
        if ($end->lessThan($start)) {
            throw $fail('LEAVE_DATE_INVALID', __('Tanggal selesai harus sama atau setelah tanggal mulai.'), 'end_date');
        }
        if ($start->year !== $end->year) {
            // shortcut: saldo per tahun; cuti lintas tahun diajukan dua kali (per tahun).
            throw $fail('LEAVE_CROSS_YEAR', __('Cuti lintas tahun harus diajukan terpisah per tahun.'), 'end_date');
        }
        if ($type->code !== 'SICK' && $start->lessThan(CarbonImmutable::today(config('hcms.display_timezone')))) {
            throw $fail('LEAVE_DATE_PAST', __('Tanggal cuti tidak boleh di masa lalu.'));
        }

        $days = $this->calendar->countWorkdays($employee->workSchedule, $start, $end);
        if ($days === 0) {
            throw $fail('LEAVE_NO_WORKDAY', __('Rentang tanggal tidak berisi hari kerja.'));
        }
        if ($type->max_days_per_request && $days > $type->max_days_per_request) {
            throw $fail('LEAVE_MAX_DAYS', __('Maksimal :n hari kerja per pengajuan.', ['n' => $type->max_days_per_request]), 'end_date');
        }
        if ($type->requires_attachment_after_days !== null && $days > $type->requires_attachment_after_days && empty($data['attachment_path'])) {
            throw $fail('LEAVE_ATTACHMENT_REQUIRED', __('Lampiran wajib untuk cuti lebih dari :n hari.', ['n' => $type->requires_attachment_after_days]), 'attachment');
        }

        return DB::transaction(function () use ($employee, $actor, $type, $start, $end, $days, $data, $fail) {
            Employee::query()->whereKey($employee->id)->lockForUpdate()->first(); // serialisasi cek overlap

            $overlap = LeaveRequest::query()->where('employee_id', $employee->id)->whereIn('status', self::ACTIVE)
                ->whereDate('start_date', '<=', $end)->whereDate('end_date', '>=', $start)->exists();
            if ($overlap) {
                throw DomainError::conflict('LEAVE_OVERLAP', __('Tanggal bertabrakan dengan cuti lain.'));
            }
            $onTrip = BusinessTrip::query()->whereIn('status', ['PENDING', 'RETURNED', 'APPROVED', 'CANCEL_PENDING', 'COMPLETED'])
                ->whereDate('depart_date', '<=', $end)->whereDate('return_date', '>=', $start)
                ->where(fn ($q) => $q->where('requester_id', $employee->id)
                    ->orWhereHas('participants', fn ($p) => $p->whereKey($employee->id)))->exists();
            if ($onTrip) {
                throw DomainError::conflict('LEAVE_OVERLAP_TRIP', __('Tanggal bertabrakan dengan perjalanan dinas.'));
            }

            if ($type->deducts_balance) {
                $balance = $this->balances->lock($employee, $type, $start->year, $start);
                if ($this->balances->available($balance, $start) < $days) {
                    throw $fail('LEAVE_BALANCE_INSUFFICIENT', __('Saldo cuti tidak cukup (tersedia :n hari).', ['n' => $this->balances->available($balance, $start)]));
                }
                $balance->increment('reserved', $days);
            }

            $leave = LeaveRequest::query()->create([
                'employee_id' => $employee->id, 'leave_type_id' => $type->id, 'start_date' => $start, 'end_date' => $end,
                'days' => $days, 'reason' => $data['reason'], 'attachment_path' => $data['attachment_path'] ?? null, 'status' => St::PENDING,
            ]);
            $this->approvals->start($leave, $actor);

            return $leave;
        });
    }
}
