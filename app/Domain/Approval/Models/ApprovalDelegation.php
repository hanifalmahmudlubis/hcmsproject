<?php

declare(strict_types=1);

namespace App\Domain\Approval\Models;

use App\Domain\Approval\Enums\ApprovalRequestType;
use App\Models\Concerns\HasPublicId;
use App\Models\User;
use Database\Factories\Approval\ApprovalDelegationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(ApprovalDelegationFactory::class)]
class ApprovalDelegation extends Model
{
    /** @use HasFactory<ApprovalDelegationFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['delegator_id', 'delegatee_id', 'request_type', 'start_date', 'end_date'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'request_type' => ApprovalRequestType::class, // null = semua jenis
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function delegator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegator_id');
    }

    /** @return BelongsTo<User, $this> */
    public function delegatee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegatee_id');
    }
}
