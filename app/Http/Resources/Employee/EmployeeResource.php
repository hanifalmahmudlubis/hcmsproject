<?php

declare(strict_types=1);

namespace App\Http\Resources\Employee;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ringkasan karyawan; field pribadi hanya di endpoint detail (show/store/update).
 * NIK/NPWP/rekening dimasking kecuali user punya employee.update (docs/09 §7).
 *
 * @mixin Employee
 */
class EmployeeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var EmployeeAssignment|null $current */
        $current = $this->relationLoaded('assignments') ? $this->assignments->first() : null;
        $detail = $request->routeIs('api.v1.employees.show', 'api.v1.employees.store', 'api.v1.employees.update');
        $full = (bool) $request->user()?->can('employee.update');
        $secret = fn (?string $value) => $value === null || $full ? $value : '****'.substr($value, -4);

        return [
            'id' => $this->public_id,
            'employee_number' => $this->employee_number,
            'full_name' => $this->full_name,
            'status' => $this->status,
            'employment_type' => $this->employment_type,
            'join_date' => $this->join_date->toDateString(),
            'position' => $current ? [
                'code' => $current->position->code,
                'name' => $current->position->name,
                'bod_level' => $current->position->bod_level,
                'assignment_type' => $current->type,
            ] : null,
            'org_unit' => $current ? ['code' => $current->position->orgUnit->code, 'name' => $current->position->orgUnit->name] : null,
            $this->mergeWhen($detail, fn () => [
                'birth_place' => $this->birth_place,
                'birth_date' => $this->birth_date?->toDateString(),
                'gender' => $this->gender,
                'religion' => $this->religion,
                'marital_status' => $this->marital_status,
                'ptkp_status' => $this->ptkp_status,
                'phone' => $this->phone,
                'address' => $this->address,
                'permanent_date' => $this->permanent_date?->toDateString(),
                'end_date' => $this->end_date?->toDateString(),
                'bank_name' => $this->bank_name,
                'bpjs_kes_no' => $this->bpjs_kes_no,
                'bpjs_tk_no' => $this->bpjs_tk_no,
                'nik_ktp' => $secret($this->nik_ktp_enc),
                'npwp' => $secret($this->npwp_enc),
                'bank_account' => $secret($this->bank_account_enc),
            ]),
        ];
    }
}
