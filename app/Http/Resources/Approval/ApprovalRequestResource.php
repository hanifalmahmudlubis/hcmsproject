<?php

declare(strict_types=1);

namespace App\Http\Resources\Approval;

use App\Domain\Approval\Contracts\Approvable;
use App\Domain\Approval\Models\ApprovalRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ApprovalRequest */
class ApprovalRequestResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'type' => $this->flow->request_type->value,
            'status' => $this->status->value,
            'current_step' => $this->current_step_sequence === null ? null : [
                'sequence' => $this->current_step_sequence,
                'name' => $this->currentStepName(),
            ],
            'requester' => ['id' => $this->requester->public_id, 'name' => $this->requester->full_name],
            'submitted_at' => $this->submitted_at->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            // detail saja (relasi approvable & actions di-load oleh ApprovalQueries::findVisible)
            'approvable' => $this->whenLoaded('approvable', fn () => [
                'type' => $this->flow->request_type->value,
                'requester_name' => $this->requester->full_name,
                'context' => $this->approvable instanceof Approvable ? $this->approvable->approvalContext() : null,
            ]),
            'can_act' => $this->whenLoaded('actions', fn () => $request->user()->can('act', $this->resource)),
            'actions' => ApprovalActionResource::collection($this->whenLoaded('actions')),
        ];
    }
}
