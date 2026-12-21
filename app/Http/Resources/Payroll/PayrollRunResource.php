<?php

declare(strict_types=1);

namespace App\Http\Resources\Payroll;

use App\Domain\Payroll\Models\PayrollRun;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PayrollRun */
class PayrollRunResource extends JsonResource
{
    /** @param array<string, int>|null $totals hasil SummarizePayrollRun (hanya di detail) */
    public function __construct(PayrollRun $resource, private readonly ?array $totals = null)
    {
        parent::__construct($resource);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'period' => $this->relationLoaded('period') ? ['id' => $this->period->public_id, 'year' => $this->period->year, 'month' => $this->period->month] : null,
            'type' => $this->type->value,
            'status' => $this->status->value,
            'progress' => $this->progress,
            'calculated_at' => $this->calculated_at?->toIso8601String(),
            'locked_at' => $this->locked_at?->toIso8601String(),
            'published_at' => $this->published_at?->toIso8601String(),
            'totals' => $this->when($this->totals !== null, $this->totals),
        ];
    }
}
