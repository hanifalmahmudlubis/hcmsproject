<?php

declare(strict_types=1);

namespace App\Domain\Overtime\Models;

use App\Domain\Approval\Contracts\Approvable;
use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\Employee\Models\Employee;
use App\Domain\Overtime\Enums\OvertimeRequestStatus;
use App\Domain\Overtime\Services\OvertimeActuals;
use App\Models\Concerns\HasPublicId;
use Database\Factories\Overtime\OvertimeRequestFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/** Rencana lembur (FR-OT). Status dicerminkan ApprovalService; actual_minutes diisi OvertimeActuals (FR-OT-03). */
#[UseFactory(OvertimeRequestFactory::class)]
class OvertimeRequest extends Model implements Approvable
{
    /** @use HasFactory<OvertimeRequestFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['employee_id', 'date', 'planned_start', 'planned_end', 'actual_minutes', 'reason', 'is_holiday', 'status'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'planned_start' => 'immutable_datetime',
            'planned_end' => 'immutable_datetime',
            'actual_minutes' => 'integer',
            'is_holiday' => 'boolean',
            'status' => OvertimeRequestStatus::class,
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return MorphOne<ApprovalRequest, $this> */
    public function approvalRequest(): MorphOne
    {
        return $this->morphOne(ApprovalRequest::class, 'approvable');
    }

    public function approvalRequestType(): ApprovalRequestType
    {
        return ApprovalRequestType::OVERTIME;
    }

    public function requester(): Employee
    {
        return $this->employee;
    }

    public function approvalContext(): array
    {
        return ['is_holiday' => $this->is_holiday, 'hours' => round($this->planned_start->diffInMinutes($this->planned_end) / 60, 2)];
    }

    /** Absen bisa sudah lengkap sebelum approval final (approval terlambat) → hitung aktual sekarang. */
    public function onApproved(): void
    {
        $this->status = OvertimeRequestStatus::APPROVED; // hook jalan sebelum mirror
        $this->saveQuietly();
        app(OvertimeActuals::class)->sync($this->employee_id, $this->date->toDateString());
    }

    public function onRejected(): void {}

    /** Batal setelah disetujui: aktual dikosongkan agar tidak dibayar. */
    public function onCancelled(): void
    {
        $this->forceFill(['actual_minutes' => null])->saveQuietly();
    }
}
