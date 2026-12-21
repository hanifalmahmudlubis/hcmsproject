<?php

declare(strict_types=1);

namespace App\Http\Resources\Training;

use App\Domain\Training\Models\TrainingParticipant;
use App\Http\Resources\Approval\ApprovalSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TrainingParticipant */
class TrainingParticipantResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'training' => $this->whenLoaded('training', fn () => ['id' => $this->training->public_id, 'title' => $this->training->title, 'start_date' => $this->training->start_date->toDateString()]),
            'employee' => $this->whenLoaded('employee', fn () => ['id' => $this->employee->public_id, 'name' => $this->employee->full_name]),
            'status' => $this->status->value,
            'score' => $this->score,
            'has_certificate' => $this->certificate_document_id !== null,
            'approval' => $this->whenLoaded('approvalRequest', fn () => $this->approvalRequest ? new ApprovalSummaryResource($this->approvalRequest) : null),
        ];
    }
}
