<?php

declare(strict_types=1);

namespace App\Domain\Permission\Models;

use App\Domain\Approval\Contracts\Approvable;
use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\Attendance\Services\DailyStatusCalculator;
use App\Domain\Employee\Models\Employee;
use App\Domain\Permission\Enums\PermissionRequestStatus;
use App\Domain\Permission\Enums\PermissionType;
use App\Models\Concerns\HasPublicId;
use Database\Factories\Permission\PermissionRequestFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/** Izin (FR-PRM). Status dicerminkan ApprovalService; hook hanya menghitung ulang status absen hari itu (FR-PRM-05). */
#[UseFactory(PermissionRequestFactory::class)]
class PermissionRequest extends Model implements Approvable
{
    /** @use HasFactory<PermissionRequestFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['employee_id', 'type', 'date', 'start_time', 'end_time', 'destination', 'reason', 'attachment_path', 'status'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'type' => PermissionType::class,
            'date' => 'immutable_date',
            'status' => PermissionRequestStatus::class,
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
        return ApprovalRequestType::PERMISSION;
    }

    public function requester(): Employee
    {
        return $this->employee;
    }

    public function approvalContext(): array
    {
        return ['type' => $this->type->value];
    }

    public function onApproved(): void
    {
        $this->status = PermissionRequestStatus::APPROVED;
        $this->saveQuietly();
        $this->recompute();
    }

    public function onRejected(): void {}

    public function onCancelled(): void
    {
        if ($this->status === PermissionRequestStatus::CANCEL_PENDING) {
            $this->status = PermissionRequestStatus::CANCELLED;
            $this->saveQuietly();
            $this->recompute();
        }
    }

    private function recompute(): void
    {
        app(DailyStatusCalculator::class)->recompute($this->employee, $this->date->toDateString());
    }
}
