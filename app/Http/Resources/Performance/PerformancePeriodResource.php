<?php

declare(strict_types=1);

namespace App\Http\Resources\Performance;

use App\Domain\Performance\Models\PerformancePeriod;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PerformancePeriod */
class PerformancePeriodResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id, 'name' => $this->name, 'status' => $this->status->value,
            'start_date' => $this->start_date->toDateString(), 'end_date' => $this->end_date->toDateString(),
            'reviews_count' => $this->whenCounted('reviews'),
        ];
    }
}
