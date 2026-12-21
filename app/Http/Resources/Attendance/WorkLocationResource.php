<?php

declare(strict_types=1);

namespace App\Http\Resources\Attendance;

use App\Domain\Attendance\Models\WorkLocation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Data master tanpa kolom public_id → id integer dipakai sebagai kunci (lihat laporan Tahap 4).
 *
 * @mixin WorkLocation
 */
class WorkLocationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'radius_m' => $this->radius_m,
            'timezone' => $this->timezone,
            'is_active' => $this->is_active,
        ];
    }
}
