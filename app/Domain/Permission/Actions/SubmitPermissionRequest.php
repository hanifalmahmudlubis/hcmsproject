<?php

declare(strict_types=1);

namespace App\Domain\Permission\Actions;

use App\Domain\Approval\Services\ApprovalService;
use App\Domain\Employee\Models\Employee;
use App\Domain\Permission\Enums\PermissionRequestStatus as St;
use App\Domain\Permission\Models\PermissionRequest;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Illuminate\Support\Facades\DB;

/** Ajukan izin (FR-PRM-01/02). Jam lokal (HH:MM); satu izin aktif yang jamnya beririsan per tanggal. */
class SubmitPermissionRequest
{
    public function __construct(private readonly ApprovalService $approvals) {}

    /** @param array{type: string, date: string, start_time: string, end_time: string, reason: string, destination?: ?string, attachment_path?: ?string} $data */
    public function handle(Employee $employee, User $actor, array $data): PermissionRequest
    {
        if ($data['end_time'] <= $data['start_time']) {
            $msg = __('Jam selesai harus setelah jam mulai.');
            throw new DomainError('PERMISSION_TIME_INVALID', $msg, 422, ['end_time' => [$msg]]);
        }

        return DB::transaction(function () use ($employee, $actor, $data) {
            Employee::query()->whereKey($employee->id)->lockForUpdate()->first(); // serialisasi cek overlap

            $overlap = PermissionRequest::query()->where('employee_id', $employee->id)->whereDate('date', $data['date'])
                ->whereIn('status', [St::PENDING, St::RETURNED, St::APPROVED, St::CANCEL_PENDING])
                ->where('start_time', '<', $data['end_time'])->where('end_time', '>', $data['start_time'])->exists();
            if ($overlap) {
                throw DomainError::conflict('PERMISSION_OVERLAP', __('Jam izin bertabrakan dengan izin lain.'));
            }

            $permission = PermissionRequest::query()->create([
                'employee_id' => $employee->id, 'type' => $data['type'], 'date' => $data['date'],
                'start_time' => $data['start_time'], 'end_time' => $data['end_time'], 'destination' => $data['destination'] ?? null,
                'reason' => $data['reason'], 'attachment_path' => $data['attachment_path'] ?? null, 'status' => St::PENDING,
            ]);
            $this->approvals->start($permission, $actor);

            return $permission;
        });
    }
}
