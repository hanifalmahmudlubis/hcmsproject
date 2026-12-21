<?php

declare(strict_types=1);

namespace App\Http\Resources\Training;

use App\Domain\Training\Models\Training;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Training */
class TrainingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'title' => $this->title,
            'provider' => $this->provider,
            'type' => $this->type->value,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'quota' => $this->quota,
            'seats_taken' => $this->whenCounted('activeParticipants'),
            'cost' => $this->cost,
        ];
    }
}
