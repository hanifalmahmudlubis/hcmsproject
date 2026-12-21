<?php

declare(strict_types=1);

namespace App\Http\Resources\Leave;

use App\Domain\Leave\Models\LeaveBalance;
use App\Domain\Leave\Services\LeaveBalanceService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LeaveBalance */
class LeaveBalanceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'leave_type' => ['id' => $this->leaveType->public_id, 'code' => $this->leaveType->code, 'name' => $this->leaveType->name],
            'year' => $this->year,
            'entitled' => $this->entitled,
            'carried_over' => $this->carried_over,
            'carry_over_expires_at' => $this->expires_at?->toDateString(),
            'used' => $this->used,
            'reserved' => $this->reserved,
            'available' => app(LeaveBalanceService::class)->available($this->resource),
        ];
    }
}
