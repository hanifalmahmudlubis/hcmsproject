<?php

declare(strict_types=1);

namespace App\Http\Resources\Payroll;

use App\Domain\Payroll\Models\PayrollItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PayrollItem */
class PayslipResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'period' => ['year' => $this->run->period->year, 'month' => $this->run->period->month],
            'run_type' => $this->run->type->value,
            'published_at' => $this->run->published_at?->toIso8601String(),
            'gross' => $this->gross,
            'total_deduction' => $this->total_deduction,
            'pph21' => $this->pph21,
            'take_home_pay' => $this->take_home_pay,
        ];
    }
}
