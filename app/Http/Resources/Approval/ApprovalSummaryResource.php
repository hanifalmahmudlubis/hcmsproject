<?php

declare(strict_types=1);

namespace App\Http\Resources\Approval;

use App\Domain\Approval\Models\ApprovalRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Ringkasan approval untuk resource pengajuan (cuti/izin); riwayat hanya bila `actions` di-load (detail). @mixin ApprovalRequest */
class ApprovalSummaryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'status' => $this->status->value,
            'current_step' => $this->current_step_sequence,
            'current_approver' => $this->currentApprover?->name,
            'current_role' => $this->current_role,
            'actions' => ApprovalActionResource::collection($this->whenLoaded('actions')),
        ];
    }
}
