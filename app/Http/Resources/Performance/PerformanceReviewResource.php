<?php

declare(strict_types=1);

namespace App\Http\Resources\Performance;

use App\Domain\Performance\Enums\PerformanceReviewStatus;
use App\Domain\Performance\Models\PerformanceReview;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PerformanceReview */
class PerformanceReviewResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        // Skor atasan & hasil kalibrasi disembunyikan dari pemilik sampai FINAL.
        $showAll = $this->status === PerformanceReviewStatus::FINAL || $user->can('assess', $this->resource) || $user->can('finalize', $this->resource);

        return [
            'id' => $this->public_id,
            'status' => $this->status->value,
            'period' => $this->whenLoaded('period', fn () => ['id' => $this->period->public_id, 'name' => $this->period->name, 'status' => $this->period->status->value,
                'start_date' => $this->period->start_date->toDateString(), 'end_date' => $this->period->end_date->toDateString()]),
            'employee' => $this->whenLoaded('employee', fn () => ['id' => $this->employee->public_id, 'full_name' => $this->employee->full_name]),
            'reviewer' => $this->whenLoaded('reviewer', fn () => $this->reviewer ? ['id' => $this->reviewer->public_id, 'full_name' => $this->reviewer->full_name] : null),
            'self_score' => $this->self_score,
            'manager_score' => $showAll ? $this->manager_score : null,
            'final_score' => $showAll ? $this->final_score : null,
            'category' => $showAll ? $this->category?->value : null,
            'items' => $this->whenLoaded('kpiItems', fn () => $this->kpiItems->sortBy('id')->values()->map(fn ($i, $n) => [
                'no' => $n + 1, 'name' => $i->name, 'weight' => $i->weight, 'target' => $i->target, 'actual' => $i->actual,
                'unit' => $i->unit, 'polarity' => $i->polarity->value, 'score' => $i->score,
            ])),
        ];
    }
}
