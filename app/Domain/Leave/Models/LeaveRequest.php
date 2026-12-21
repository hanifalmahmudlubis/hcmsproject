<?php

declare(strict_types=1);

namespace App\Domain\Leave\Models;

use App\Domain\Approval\Contracts\Approvable;
use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\Attendance\Services\DailyStatusCalculator;
use App\Domain\Employee\Models\Employee;
use App\Domain\Leave\Enums\LeaveRequestStatus;
use App\Domain\Leave\Services\LeaveBalanceService;
use App\Models\Concerns\HasPublicId;
use Carbon\CarbonPeriod;
use Database\Factories\Leave\LeaveRequestFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Pengajuan cuti. Kolom `status` dicerminkan oleh ApprovalService; hook on* mengurus saldo
 * (reserved → used saat final APPROVED, FR-LV-08) dan status absen harian.
 */
#[UseFactory(LeaveRequestFactory::class)]
class LeaveRequest extends Model implements Approvable
{
    /** @use HasFactory<LeaveRequestFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['employee_id', 'leave_type_id', 'start_date', 'end_date', 'days', 'reason', 'attachment_path', 'status'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'days' => 'integer',
            'status' => LeaveRequestStatus::class,
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<LeaveType, $this> */
    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    /** @return MorphOne<ApprovalRequest, $this> */
    public function approvalRequest(): MorphOne
    {
        return $this->morphOne(ApprovalRequest::class, 'approvable');
    }

    public function approvalRequestType(): ApprovalRequestType
    {
        return ApprovalRequestType::LEAVE;
    }

    public function requester(): Employee
    {
        return $this->employee;
    }

    public function approvalContext(): array
    {
        return ['days' => $this->days, 'leave_type' => $this->leaveType?->code];
    }

    public function onApproved(): void
    {
        $this->moveBalance(reserved: -$this->days, used: $this->days);
        $this->status = LeaveRequestStatus::APPROVED; // hook jalan sebelum mirror; recompute harus melihat APPROVED
        $this->saveQuietly();
        $this->recomputeDays();
    }

    public function onRejected(): void
    {
        $this->moveBalance(reserved: -$this->days);
    }

    /** Hook dipanggil sebelum status dicerminkan: CANCEL_PENDING = cuti yang sudah disetujui dibatalkan. */
    public function onCancelled(): void
    {
        if ($this->status === LeaveRequestStatus::CANCEL_PENDING) {
            $this->moveBalance(used: -$this->days);
            $this->status = LeaveRequestStatus::CANCELLED; // agar recompute tidak lagi melihat cuti ini
            $this->saveQuietly();
            $this->recomputeDays();
        } else {
            $this->moveBalance(reserved: -$this->days);
        }
    }

    private function moveBalance(int $reserved = 0, int $used = 0): void
    {
        $type = $this->leaveType;
        if (! $type?->deducts_balance) {
            return;
        }
        $balance = app(LeaveBalanceService::class)->lock($this->employee, $type, $this->start_date->year);
        $balance->forceFill(['reserved' => $balance->reserved + $reserved, 'used' => $balance->used + $used])->save();
    }

    private function recomputeDays(): void
    {
        $calc = app(DailyStatusCalculator::class);
        foreach (CarbonPeriod::create($this->start_date, $this->end_date) as $day) {
            $calc->recompute($this->employee, $day->toDateString());
        }
    }
}
