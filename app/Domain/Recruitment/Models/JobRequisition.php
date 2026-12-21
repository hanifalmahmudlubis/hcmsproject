<?php

declare(strict_types=1);

namespace App\Domain\Recruitment\Models;

use App\Domain\Approval\Contracts\Approvable;
use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\Employee\Models\Employee;
use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Organization\Models\Position;
use App\Domain\Recruitment\Enums\RequisitionStatus;
use App\Models\Concerns\HasPublicId;
use App\Models\User;
use Database\Factories\Recruitment\JobRequisitionFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

#[UseFactory(JobRequisitionFactory::class)]
class JobRequisition extends Model implements Approvable
{
    /** @use HasFactory<JobRequisitionFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['org_unit_id', 'position_id', 'quantity', 'reason', 'status', 'requested_by'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'status' => RequisitionStatus::class,
            'quantity' => 'integer',
        ];
    }

    /** @return BelongsTo<OrgUnit, $this> */
    public function orgUnit(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class);
    }

    /** @return BelongsTo<Position, $this> */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return HasMany<JobPosting, $this> */
    public function postings(): HasMany
    {
        return $this->hasMany(JobPosting::class, 'requisition_id');
    }

    /** @return MorphOne<ApprovalRequest, $this> */
    public function approvalRequest(): MorphOne
    {
        return $this->morphOne(ApprovalRequest::class, 'approvable');
    }

    public function approvalRequestType(): ApprovalRequestType
    {
        return ApprovalRequestType::MPP;
    }

    public function requester(): Employee
    {
        return $this->requestedBy->employee;
    }

    public function approvalContext(): array
    {
        return ['quantity' => $this->quantity, 'unit' => $this->orgUnit->name, 'position' => $this->position?->name, 'reason' => $this->reason];
    }

    /** Hook jalan sebelum engine mencerminkan status. Lowongan baru dibuat manual oleh recruiter dari requisition APPROVED. */
    public function onApproved(): void {}

    public function onRejected(): void {}

    public function onCancelled(): void {}
}
