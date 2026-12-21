<?php

declare(strict_types=1);

namespace App\Http\Resources\Recruitment;

use App\Domain\Recruitment\Models\JobApplication;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin JobApplication */
class JobApplicationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'posting' => ['id' => $this->posting->public_id, 'title' => $this->posting->title],
            'candidate' => ['name' => $this->candidate->name, 'email' => $this->candidate->email, 'phone' => $this->candidate->phone, 'has_cv' => $this->candidate->cv_path !== null],
            'stage' => $this->stage->value,
            'status' => $this->status->value,
            'notes' => $this->notes,
            'applied_at' => $this->created_at->toIso8601String(),
            'history' => $this->whenLoaded('activities', fn () => $this->activities->where('event', 'stage')->sortBy('id')->values()->map(fn ($a) => [
                'from' => $a->properties['from'] ?? null, 'to' => $a->properties['to'] ?? null, 'note' => $a->properties['note'] ?? null,
                'by' => $a->causer?->name, 'at' => $a->created_at->toIso8601String(),
            ])),
        ];
    }
}
