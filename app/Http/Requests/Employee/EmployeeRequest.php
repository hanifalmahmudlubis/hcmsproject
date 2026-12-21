<?php

declare(strict_types=1);

namespace App\Http\Requests\Employee;

use App\Domain\Employee\Enums\EmployeeStatus;
use App\Domain\Employee\Enums\EmploymentType;
use App\Domain\Employee\Enums\Gender;
use App\Domain\Employee\Enums\PtkpStatus;
use App\Domain\Employee\Models\Employee;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Buat (POST) & ubah (PATCH, parsial) karyawan. Otorisasi di controller (Policy + scope). */
class EmployeeRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Hanya untuk aturan unik; scope & otorisasi tetap dicek controller.
        $employee = Str::isUuid((string) $this->route('employee')) ? Employee::withTrashed()->where('public_id', $this->route('employee'))->first() : null;
        $required = $employee ? 'sometimes' : 'required';

        return [
            'employee_number' => [$required, 'string', 'max:30', Rule::unique('employees')->ignore($employee?->id)],
            'full_name' => [$required, 'string', 'max:255'],
            'nik_ktp' => ['nullable', 'digits:16', function (string $attr, mixed $value, Closure $fail) use ($employee) {
                $taken = Employee::withTrashed()->where('nik_ktp_hash', Employee::hashNik((string) $value))
                    ->when($employee, fn ($q) => $q->whereKeyNot($employee->id))->exists();
                if ($taken) {
                    $fail(__('NIK KTP sudah terdaftar.'));
                }
            }],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'religion' => ['nullable', 'string', 'max:30'],
            'marital_status' => ['nullable', 'string', 'max:20'],
            'ptkp_status' => ['sometimes', 'required', Rule::enum(PtkpStatus::class)],
            'npwp' => ['nullable', 'string', 'regex:/^[0-9.\-]{15,20}$/'],
            'bank_name' => ['nullable', 'string', 'max:50'],
            'bank_account' => ['nullable', 'string', 'regex:/^[0-9]{5,30}$/'],
            'bpjs_kes_no' => ['nullable', 'string', 'max:30'],
            'bpjs_tk_no' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'employment_type' => [$required, Rule::enum(EmploymentType::class)],
            'join_date' => [$required, 'date'],
            'permanent_date' => ['nullable', 'date', 'after_or_equal:join_date'],
            'end_date' => ['nullable', 'date', 'required_if:status,INACTIVE,TERMINATED'],
            // Karyawan baru selalu ACTIVE (default DB); status hanya diubah lewat update (nonaktifkan, FR-EMP-01).
            'status' => $employee ? ['sometimes', 'required', Rule::enum(EmployeeStatus::class)] : ['prohibited'],
        ];
    }
}
