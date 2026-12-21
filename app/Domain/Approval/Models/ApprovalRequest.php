<?php

declare(strict_types=1);

namespace App\Domain\Approval\Models;

use App\Domain\Approval\Enums\ApprovalStatus;
use App\Domain\Employee\Models\Employee;
use App\Models\Concerns\HasPublicId;
use App\Models\User;
use Database\Factories\Approval\ApprovalRequestFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Instance approval, polymorphic ke pengajuan (docs/04 §2). Status hanya diubah lewat ApprovalService.
 */
#[UseFactory(ApprovalRequestFactory::class)]
class ApprovalRequest extends Model
{
    /** @use HasFactory<ApprovalRequestFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = [
        'approvable_type', 'approvable_id', 'flow_id', 'requester_id', 'status',
        'current_step_sequence', 'current_approver_id', 'current_role', 'submitted_at', 'completed_at',
    ];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'status' => ApprovalStatus::class,
            'current_step_sequence' => 'integer',
            'submitted_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<ApprovalFlow, $this> */
    public function flow(): BelongsTo
    {
        return $this->belongsTo(ApprovalFlow::class, 'flow_id');
    }

    /** @return BelongsTo<Employee, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'requester_id');
    }

    /** @return BelongsTo<User, $this> */
    public function currentApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_approver_id');
    }

    /** @return HasMany<ApprovalAction, $this> */
    public function actions(): HasMany
    {
        return $this->hasMany(ApprovalAction::class)->orderBy('id');
    }

    /** Nama step aktif (butuh relasi flow.steps ter-load). */
    public function currentStepName(): ?string
    {
        return $this->current_step_sequence === null ? null
            : $this->flow->steps->firstWhere('sequence', $this->current_step_sequence)?->name;
    }
}
