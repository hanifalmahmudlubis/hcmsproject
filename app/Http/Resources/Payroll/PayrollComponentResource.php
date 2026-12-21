<?php

declare(strict_types=1);

namespace App\Http\Resources\Payroll;

use App\Domain\Payroll\Models\PayrollComponent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PayrollComponent */
class PayrollComponentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'kind' => $this->kind->value,
            'is_taxable' => $this->is_taxable,
            'is_system' => $this->calculator_class !== null,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
        ];
    }
}
