<?php

declare(strict_types=1);

namespace App\Http\Resources\Organization;

use App\Domain\Organization\Models\OrgUnit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OrgUnit */
class OrgUnitResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'level_name' => $this->level_name,
            'parent_code' => $this->whenLoaded('parent', fn () => $this->parent?->code),
            'effective_from' => $this->effective_from->toDateString(),
            'effective_to' => $this->effective_to?->toDateString(),
            'is_active' => $this->isActive(),
            'children' => self::collection($this->whenLoaded('children')),
        ];
    }

    private function isActive(): bool
    {
        $today = now(config('hcms.display_timezone'))->toDateString();

        return $this->effective_from->toDateString() <= $today
            && ($this->effective_to === null || $this->effective_to->toDateString() >= $today);
    }
}
