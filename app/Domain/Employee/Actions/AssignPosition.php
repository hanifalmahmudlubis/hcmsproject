<?php

declare(strict_types=1);

namespace App\Domain\Employee\Actions;

use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Enums\AssignmentType;
use App\Domain\Organization\Models\Position;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Mutasi/promosi (FR-EMP-06, docs/03): penugasan baru menutup penugasan utama sebelumnya
 * (effective_to = sehari sebelum effective_from) — riwayat tidak ditimpa.
 * FR-ORG-03: jabatan struktural maksimal 1 pemegang DEFINITIF aktif pada tanggal yang beririsan.
 */
class AssignPosition
{
    /**
     * @param  array{position: string, type?: string, effective_from: string, effective_to?: ?string, is_primary?: bool}  $data
     */
    public function handle(Employee $employee, array $data, User $actor): EmployeeAssignment
    {
        $type = AssignmentType::from($data['type'] ?? AssignmentType::DEFINITIF->value);
        $isPrimary = (bool) ($data['is_primary'] ?? true);
        $from = CarbonImmutable::parse($data['effective_from'])->toDateString();
        $to = $data['effective_to'] ?? null;

        return DB::transaction(function () use ($employee, $data, $type, $isPrimary, $from, $to, $actor) {
            // Kunci karyawan & jabatan agar dua mutasi bersamaan tidak lolos cek bersamaan.
            Employee::query()->whereKey($employee->id)->lockForUpdate()->first();
            $position = Position::query()->where('code', $data['position'])->lockForUpdate()->firstOrFail();

            if ($type === AssignmentType::DEFINITIF && $position->is_structural) {
                $filled = EmployeeAssignment::query()
                    ->where('position_id', $position->id)
                    ->where('type', AssignmentType::DEFINITIF)
                    ->where('employee_id', '!=', $employee->id)
                    ->whereHas('employee', fn ($q) => $q->where('status', EmployeeStatus::ACTIVE))
                    ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $from))
                    ->when($to, fn ($q) => $q->where('effective_from', '<=', $to))
                    ->exists();
                if ($filled) {
                    throw DomainError::conflict('POSITION_ALREADY_FILLED', __('Jabatan sudah diisi pejabat definitif pada periode tersebut.'));
                }
            }

            if ($isPrimary) {
                $current = EmployeeAssignment::query()
                    ->where('employee_id', $employee->id)
                    ->where('is_primary', true)
                    ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $from))
                    ->lockForUpdate()
                    ->get();
                if ($current->contains(fn (EmployeeAssignment $a) => $a->effective_from->toDateString() >= $from)) {
                    throw new DomainError('ASSIGNMENT_DATE_INVALID', __('Tanggal berlaku harus setelah penugasan utama terakhir.'), 422);
                }
                $current->each(fn (EmployeeAssignment $a) => $a->update(['effective_to' => CarbonImmutable::parse($from)->subDay()->toDateString()]));
            }

            $assignment = $employee->assignments()->create([
                'position_id' => $position->id,
                'type' => $type,
                'is_primary' => $isPrimary,
                'effective_from' => $from,
                'effective_to' => $to,
            ]);

            activity()->performedOn($employee)->causedBy($actor)->event('employee.assigned')
                ->withProperties(['position' => $position->code, 'type' => $type->value, 'effective_from' => $from, 'effective_to' => $to])
                ->log('Penugasan jabatan baru');

            return $assignment->setRelation('position', $position->load('orgUnit'));
        });
    }
}
