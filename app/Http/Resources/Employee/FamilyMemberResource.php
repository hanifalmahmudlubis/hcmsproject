<?php

declare(strict_types=1);

namespace App\Http\Resources\Employee;

use App\Domain\Employee\Models\FamilyMember;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin FamilyMember */
class FamilyMemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'relation' => $this->relation,
            'name' => $this->name,
            'birth_date' => $this->birth_date?->toDateString(),
            'is_dependent' => $this->is_dependent,
            'education_level' => $this->education_level,
            'is_married' => $this->is_married,
            'is_working' => $this->is_working,
        ];
    }
}
