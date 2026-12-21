<?php

declare(strict_types=1);

namespace App\Domain\Approval\Models;

use App\Domain\Approval\Enums\ApprovalActionType;
use App\Models\User;
use Database\Factories\Approval\ApprovalActionFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Riwayat aksi approval — append-only (docs/04 §6.5): update/delete ditolak di level model.
 */
#[UseFactory(ApprovalActionFactory::class)]
class ApprovalAction extends Model
{
    /** @use HasFactory<ApprovalActionFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['approval_request_id', 'step_sequence', 'actor_id', 'on_behalf_of_id', 'action', 'note'];

    protected function casts(): array
    {
        return [
            'step_sequence' => 'integer',
            'action' => ApprovalActionType::class,
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('approval_actions bersifat append-only.'));
        static::deleting(fn () => throw new LogicException('approval_actions bersifat append-only.'));
    }

    /** @return BelongsTo<ApprovalRequest, $this> */
    public function approvalRequest(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /** @return BelongsTo<User, $this> */
    public function onBehalfOf(): BelongsTo
    {
        return $this->belongsTo(User::class, 'on_behalf_of_id');
    }
}
