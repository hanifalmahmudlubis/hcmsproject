<?php

declare(strict_types=1);

namespace App\Http\Resources\Training;

use App\Domain\Training\Models\Certification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Certification */
class CertificationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'employee' => $this->whenLoaded('employee', fn () => ['id' => $this->employee->public_id, 'name' => $this->employee->full_name]),
            'name' => $this->name, 'issuer' => $this->issuer, 'number' => $this->number,
            'issued_at' => $this->issued_at?->toDateString(),
            'expires_at' => $this->expires_at?->toDateString(),
            'has_file' => $this->document_id !== null,
        ];
    }
}
