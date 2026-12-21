<?php

declare(strict_types=1);

namespace App\Http\Resources\BusinessTrip;

use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Http\Resources\Approval\ApprovalSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BusinessTrip */
class BusinessTripResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'requester' => ['id' => $this->employee->public_id, 'name' => $this->employee->full_name],
            'destination' => $this->destination,
            'is_overseas' => $this->is_overseas,
            'purpose' => $this->purpose,
            'depart_date' => $this->depart_date->toDateString(),
            'return_date' => $this->return_date->toDateString(),
            'days' => (int) $this->depart_date->diffInDays($this->return_date) + 1,
            'participants' => $this->whenLoaded('participants', fn () => $this->participants->map(fn ($e) => ['id' => $e->public_id, 'name' => $e->full_name])->all()),
            'total_budget' => $this->total_budget,
            'advance_amount' => $this->advance_amount,
            'realized_amount' => $this->realized_amount,
            // Positif: perusahaan membayar kekurangan; negatif: karyawan mengembalikan kelebihan uang muka.
            'settlement' => $this->realized_amount === null ? null : $this->realized_amount - $this->advance_amount,
            'status' => $this->status->value,
            'costs' => $this->whenLoaded('costs', fn () => $this->costs->map(fn ($c) => [
                'category' => $c->category->value, 'planned_amount' => $c->planned_amount,
                'actual_amount' => $c->actual_amount, 'has_receipt' => $c->receipt_path !== null,
            ])->all()),
            'approval' => $this->approvalRequest ? new ApprovalSummaryResource($this->approvalRequest) : null,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
