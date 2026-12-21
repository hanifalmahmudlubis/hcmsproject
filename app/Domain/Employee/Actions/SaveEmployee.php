<?php

declare(strict_types=1);

namespace App\Domain\Employee\Actions;

use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Models\Employee;
use App\Domain\System\Actions\UpdateUserAccess;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Buat/ubah karyawan (FR-EMP-01..04). Field sensitif disimpan terenkripsi; NIK juga di-hash untuk cek unik.
 * Menonaktifkan = status INACTIVE/TERMINATED (+ end_date); baris tidak pernah dihapus permanen.
 */
class SaveEmployee
{
    private const SENSITIVE = ['nik_ktp' => 'nik_ktp_enc', 'npwp' => 'npwp_enc', 'bank_account' => 'bank_account_enc'];

    /**
     * @param  array<string, mixed>  $data  hasil FormRequest::validated()
     */
    public function handle(array $data, User $actor, ?Employee $employee = null): Employee
    {
        // Atomik: bila menonaktifkan user ditolak (mis. super admin terakhir), perubahan karyawan ikut batal.
        return DB::transaction(fn () => $this->save($data, $actor, $employee));
    }

    /** @param  array<string, mixed>  $data */
    private function save(array $data, User $actor, ?Employee $employee): Employee
    {
        $employee ??= new Employee;
        $changedSensitive = [];

        foreach (self::SENSITIVE as $input => $column) {
            if (! array_key_exists($input, $data)) {
                continue;
            }
            $value = $data[$input] === '' ? null : $data[$input];
            unset($data[$input]);
            if ($value !== $employee->{$column}) {
                $data[$column] = $value;
                $changedSensitive[] = $input;
            }
            if ($input === 'nik_ktp') {
                $data['nik_ktp_hash'] = $value === null ? null : Employee::hashNik($value);
            }
        }

        $isNew = ! $employee->exists;
        $employee->fill($data);
        $statusChanged = $employee->isDirty('status');
        $employee->save();
        if ($isNew) {
            $employee->refresh(); // muat default DB (status ACTIVE, ptkp_status TK/0)
        }

        // Karyawan keluar/nonaktif → akun login ikut dinonaktifkan (cabut sesi & token).
        if ($statusChanged && $employee->status !== EmployeeStatus::ACTIVE && $employee->user?->is_active && ! $employee->user->is($actor)) {
            app(UpdateUserAccess::class)->setActive($employee->user, false, $actor);
        }

        $log = fn (string $event, string $message, array $props = []) => activity()->performedOn($employee)->causedBy($actor)
            ->event($event)->withProperties($props)->log($message);

        if ($isNew) {
            $log('employee.created', 'Karyawan dibuat');
        } elseif ($statusChanged) {
            $log('employee.status_changed', 'Status karyawan diubah', ['status' => $employee->status->value, 'end_date' => $employee->end_date?->toDateString()]);
        }
        if ($changedSensitive && ! $isNew) {
            // Hanya nama field — nilai sensitif tidak ditulis ke log (docs/09 §7).
            $log('employee.sensitive_updated', 'Data sensitif karyawan diubah', ['fields' => $changedSensitive]);
        }

        return $employee;
    }
}
