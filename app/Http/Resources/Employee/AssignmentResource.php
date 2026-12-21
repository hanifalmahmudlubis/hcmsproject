<?php

declare(strict_types=1);

namespace App\Http\Resources\Employee;

use App\Domain\Employee\Models\EmployeeAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EmployeeAssignment */
class AssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'position' => ['code' => $this->position->code, 'name' => $this->position->name, 'bod_level' => $this->position->bod_level],
            'org_unit' => ['code' => $this->position->orgUnit->code, 'name' => $this->position->orgUnit->name],
            'type' => $this->type,
            'is_primary' => $this->is_primary,
            'effective_from' => $this->effective_from->toDateString(),
            'effective_to' => $this->effective_to?->toDateString(),
        ];
    }
}
