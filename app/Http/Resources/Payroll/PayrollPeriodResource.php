<?php

declare(strict_types=1);

namespace App\Http\Resources\Payroll;

use App\Domain\Payroll\Models\PayrollPeriod;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PayrollPeriod */
class PayrollPeriodResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'year' => $this->year,
            'month' => $this->month,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'cutoff_start' => $this->cutoff_start->toDateString(),
            'cutoff_end' => $this->cutoff_end->toDateString(),
            'runs' => $this->whenLoaded('runs', fn () => $this->runs->map(fn ($run) => new PayrollRunResource($run))), // map() manual: collection() menyuntik key sebagai argumen ke-2,
        ];
    }
}
