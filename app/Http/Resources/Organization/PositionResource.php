<?php

declare(strict_types=1);

namespace App\Http\Resources\Organization;

use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Position */
class PositionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'org_unit_code' => $this->whenLoaded('orgUnit', fn () => $this->orgUnit->code),
            'parent_position_code' => $this->whenLoaded('parentPosition', fn () => $this->parentPosition?->code),
            'grade_code' => $this->whenLoaded('grade', fn () => $this->grade?->code),
            'bod_level' => $this->bod_level?->value,
            'bod_level_label' => $this->bod_level?->label(),
            'is_structural' => $this->is_structural,
            'overtime_eligible' => $this->overtime_eligible,
            'holders' => $this->whenLoaded('holders', fn () => $this->holders->map(fn (EmployeeAssignment $a) => [
                'employee_id' => $a->employee->public_id,
                'full_name' => $a->employee->full_name,
                'type' => $a->type->value,
            ])->values()),
        ];
    }
}
