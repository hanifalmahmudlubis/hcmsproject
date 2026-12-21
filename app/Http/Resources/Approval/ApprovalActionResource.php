<?php

declare(strict_types=1);

namespace App\Http\Resources\Approval;

use App\Domain\Approval\Models\ApprovalAction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ApprovalAction */
class ApprovalActionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'action' => $this->action->value,
            'step_sequence' => $this->step_sequence,
            'actor_name' => $this->actor?->name,
            'on_behalf_of_name' => $this->onBehalfOf?->name,
            'note' => $this->note,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
