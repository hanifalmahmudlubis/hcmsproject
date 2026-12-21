<?php

declare(strict_types=1);

namespace App\Domain\Approval\Models;

use App\Domain\Approval\Enums\ApprovalRequestType;
use Database\Factories\Approval\ApprovalFlowFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(ApprovalFlowFactory::class)]
class ApprovalFlow extends Model
{
    /** @use HasFactory<ApprovalFlowFactory> */
    use HasFactory;

    protected $fillable = ['request_type', 'name', 'is_active', 'escalation_enabled'];

    protected function casts(): array
    {
        return [
            'request_type' => ApprovalRequestType::class,
            'is_active' => 'boolean',
            'escalation_enabled' => 'boolean',
        ];
    }

    /** @return HasMany<ApprovalFlowStep, $this> */
    public function steps(): HasMany
    {
        return $this->hasMany(ApprovalFlowStep::class, 'flow_id')->orderBy('sequence');
    }

    /** @return HasMany<ApprovalRequest, $this> */
    public function requests(): HasMany
    {
        return $this->hasMany(ApprovalRequest::class, 'flow_id');
    }
}
