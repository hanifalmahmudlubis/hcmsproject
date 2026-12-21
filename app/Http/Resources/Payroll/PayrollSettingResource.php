<?php

declare(strict_types=1);

namespace App\Http\Resources\Payroll;

use App\Domain\Payroll\Models\PayrollSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PayrollSetting */
class PayrollSettingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['key' => $this->key, 'effective_from' => $this->effective_from->toDateString(), 'value' => $this->value];
    }
}
