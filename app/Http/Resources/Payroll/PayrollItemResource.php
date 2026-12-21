<?php

declare(strict_types=1);

namespace App\Http\Resources\Payroll;

use App\Domain\Payroll\Models\PayrollItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PayrollItem */
class PayrollItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'employee' => ['id' => $this->employee->public_id, 'employee_number' => $this->employee->employee_number, 'full_name' => $this->employee->full_name],
            'gross' => $this->gross,
            'total_deduction' => $this->total_deduction,
            'pph21' => $this->pph21,
            'take_home_pay' => $this->take_home_pay,
            'flags' => $this->flags(),
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn ($l) => [
                'code' => $l->component->code, 'name' => $l->component->name, 'kind' => $l->component->kind->value,
                'amount' => $l->amount, 'quantity' => $l->quantity, 'note' => $l->note,
            ])),
        ];
    }

    /** @return list<string> */
    private function flags(): array
    {
        // Daftar memilih flags_json (tanpa memuat snapshot penuh); detail memakai snapshot.
        $raw = $this->resource->getAttribute('flags_json');

        return $raw !== null ? json_decode($raw, true) : ($this->calculation_snapshot['meta']['flags'] ?? []);
    }
}
