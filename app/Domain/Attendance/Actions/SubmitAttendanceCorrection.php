<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Actions;

use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Attendance\Enums\CorrectionStatus;
use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Models\AttendanceCorrection;
use App\Domain\Employee\Models\Employee;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Ajukan koreksi absen (FR-ATT-08). Jam diinput lokal (timezone lokasi kerja) → disimpan UTC.
 * Jam pulang ≤ jam masuk = shift malam (pulang keesokan hari). Satu koreksi PENDING per tanggal.
 */
class SubmitAttendanceCorrection
{
    public function __construct(private readonly ApprovalService $approvals) {}

    /** @param array{date: string, requested_in?: ?string, requested_out?: ?string, reason: string} $data */
    public function handle(Employee $employee, User $actor, array $data): AttendanceCorrection
    {
        $tz = Attendance::timezoneFor($employee);
        $date = $data['date'];
        $in = ! empty($data['requested_in']) ? CarbonImmutable::parse("$date {$data['requested_in']}", $tz)->utc() : null;
        $out = ! empty($data['requested_out']) ? CarbonImmutable::parse("$date {$data['requested_out']}", $tz)->utc() : null;
        if ($in && $out && $out->lessThanOrEqualTo($in)) {
            $out = $out->addDay();
        }
        if (($in && $in->isFuture()) || ($out && $out->isFuture())) {
            throw new DomainError('CORRECTION_TIME_INVALID', __('Jam koreksi tidak boleh di masa depan.'), 422, ['requested_out' => [__('Jam koreksi tidak boleh di masa depan.')]]);
        }

        return DB::transaction(function () use ($employee, $actor, $date, $in, $out, $data) {
            Employee::query()->whereKey($employee->id)->lockForUpdate()->first(); // serialisasi cek duplikat

            if (AttendanceCorrection::query()->where('employee_id', $employee->id)->where('date', $date)
                ->whereIn('status', [CorrectionStatus::PENDING, CorrectionStatus::RETURNED])->exists()) {
                throw DomainError::conflict('CORRECTION_ALREADY_PENDING', __('Masih ada koreksi untuk tanggal ini yang menunggu persetujuan.'));
            }

            $attendance = Attendance::query()->where('employee_id', $employee->id)->where('date', $date)->first();
            $finalIn = $in ?? $attendance?->check_in_at;
            $finalOut = $out ?? $attendance?->check_out_at;
            if ($finalIn && $finalOut && $finalOut->lessThan($finalIn)) {
                throw new DomainError('CORRECTION_TIME_INVALID', __('Jam pulang harus setelah jam masuk.'), 422, ['requested_out' => [__('Jam pulang harus setelah jam masuk.')]]);
            }

            $correction = AttendanceCorrection::query()->create([
                'employee_id' => $employee->id, 'attendance_id' => $attendance?->id, 'date' => $date,
                'requested_in' => $in, 'requested_out' => $out, 'reason' => $data['reason'], 'status' => CorrectionStatus::PENDING,
            ]);
            $this->approvals->start($correction, $actor);

            return $correction;
        });
    }
}
