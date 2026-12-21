<?php

declare(strict_types=1);

namespace App\Http\Resources\System;

use App\Domain\System\Actions\AuditLogQuery;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Activitylog\Models\Activity;

/**
 * Tanpa id integer (subject/causer diekspos via public_id saja); properti sudah dimasking.
 *
 * @mixin Activity
 */
class AuditLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $causer = $this->causer instanceof User ? $this->causer : null;

        return [
            'log_name' => $this->log_name,
            'event' => $this->event,
            'description' => $this->description,
            'subject_type' => $this->subject_type ? class_basename($this->subject_type) : null,
            'causer' => $causer ? ['id' => $causer->public_id, 'name' => $causer->name] : null,
            'properties' => AuditLogQuery::mask($this->properties?->toArray() ?? [], (bool) $request->user()?->can('payroll.view')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
