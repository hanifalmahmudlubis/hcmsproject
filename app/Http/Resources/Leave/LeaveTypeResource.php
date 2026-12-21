<?php

declare(strict_types=1);

namespace App\Http\Resources\Leave;

use App\Domain\Leave\Models\LeaveType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LeaveType */
class LeaveTypeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'code' => $this->code,
            'name' => $this->name,
            'annual_quota' => $this->annual_quota,
            'deducts_balance' => $this->deducts_balance,
            'requires_attachment_after_days' => $this->requires_attachment_after_days,
            'is_paid' => $this->is_paid,
            'max_days_per_request' => $this->max_days_per_request,
        ];
    }
}
