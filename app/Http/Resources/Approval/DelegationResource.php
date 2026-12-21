<?php

declare(strict_types=1);

namespace App\Http\Resources\Approval;

use App\Domain\Approval\Models\ApprovalDelegation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ApprovalDelegation */
class DelegationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'delegator' => ['id' => $this->delegator->public_id, 'name' => $this->delegator->name],
            'delegatee' => ['id' => $this->delegatee->public_id, 'name' => $this->delegatee->name, 'email' => $this->delegatee->email],
            'request_type' => $this->request_type?->value,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'can_delete' => $request->user()->can('delete', $this->resource),
        ];
    }
}
