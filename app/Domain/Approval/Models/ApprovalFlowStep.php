<?php

declare(strict_types=1);

namespace App\Domain\Approval\Models;

use App\Domain\Approval\Enums\ApproverType;
use Database\Factories\Approval\ApprovalFlowStepFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(ApprovalFlowStepFactory::class)]
class ApprovalFlowStep extends Model
{
    /** @use HasFactory<ApprovalFlowStepFactory> */
    use HasFactory;

    protected $fillable = ['flow_id', 'sequence', 'name', 'approver_type', 'approver_value', 'condition', 'sla_hours'];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'approver_type' => ApproverType::class,
            'condition' => 'array',
            'sla_hours' => 'integer',
        ];
    }

    /** @return BelongsTo<ApprovalFlow, $this> */
    public function flow(): BelongsTo
    {
        return $this->belongsTo(ApprovalFlow::class, 'flow_id');
    }
}
