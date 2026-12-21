<?php

declare(strict_types=1);

namespace App\Http\Resources\Recruitment;

use App\Domain\Recruitment\Models\JobPosting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin JobPosting */
class JobPostingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'requisition_id' => $this->whenLoaded('requisition', fn () => $this->requisition?->public_id),
            'title' => $this->title,
            'description' => $this->description,
            'is_public' => $this->is_public,
            'open_date' => $this->open_date->toDateString(),
            'close_date' => $this->close_date?->toDateString(),
            'applications_count' => $this->whenCounted('applications'),
        ];
    }
}
