<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Models;

use App\Domain\Approval\Contracts\Approvable;
use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\Attendance\Enums\CorrectionStatus;
use App\Domain\Attendance\Services\DailyStatusCalculator;
use App\Domain\Employee\Models\Employee;
use App\Models\Concerns\HasPublicId;
use Database\Factories\Attendance\AttendanceCorrectionFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Koreksi absen (FR-ATT-08). Kolom `status` mencerminkan status approval; efek ke `attendances`
 * hanya di hook on* (rules/approval.md), dipanggil di dalam transaksi ApprovalService.
 */
#[UseFactory(AttendanceCorrectionFactory::class)]
class AttendanceCorrection extends Model implements Approvable
{
    /** @use HasFactory<AttendanceCorrectionFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['employee_id', 'attendance_id', 'date', 'requested_in', 'requested_out', 'reason', 'status'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'requested_in' => 'immutable_datetime',
            'requested_out' => 'immutable_datetime',
            'status' => CorrectionStatus::class,
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<Attendance, $this> */
    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    /** @return MorphOne<ApprovalRequest, $this> */
    public function approvalRequest(): MorphOne
    {
        return $this->morphOne(ApprovalRequest::class, 'approvable');
    }

    public function approvalRequestType(): ApprovalRequestType
    {
        return ApprovalRequestType::ATTENDANCE_CORRECTION;
    }

    public function requester(): Employee
    {
        return $this->employee;
    }

    public function approvalContext(): array
    {
        return ['date' => $this->date->toDateString()];
    }

    /** Upsert absensi tanggal tsb: jam yang diminta menimpa, jam lain dipertahankan; status dihitung ulang. */
    public function onApproved(): void
    {
        $date = $this->date->toDateString();
        $attendance = Attendance::query()->where('employee_id', $this->employee_id)->where('date', $date)->lockForUpdate()->first()
            ?? new Attendance(['employee_id' => $this->employee_id, 'date' => $date]);

        $attendance->fill([
            'check_in_at' => $this->requested_in ?? $attendance->check_in_at,
            'check_out_at' => $this->requested_out ?? $attendance->check_out_at,
        ])->save();
        app(DailyStatusCalculator::class)->recompute($this->employee, $date, $attendance);

        $this->update(['attendance_id' => $attendance->id, 'status' => CorrectionStatus::APPROVED]);
    }

    public function onRejected(): void
    {
        $this->update(['status' => CorrectionStatus::REJECTED]);
    }

    // shortcut: pembatalan koreksi yang sudah APPROVED tidak mengembalikan jam lama (tidak disimpan); HR koreksi manual bila perlu.
    public function onCancelled(): void
    {
        $this->update(['status' => CorrectionStatus::CANCELLED]);
    }
}
