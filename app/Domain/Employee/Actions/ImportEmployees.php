<?php

declare(strict_types=1);

namespace App\Domain\Employee\Actions;

use App\Domain\Employee\Enums\EmploymentType;
use App\Domain\Employee\Enums\Gender;
use App\Domain\Employee\Enums\PtkpStatus;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeAssignment;
use App\Domain\Organization\Enums\AssignmentType;
use App\Domain\Organization\Models\Position;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Import karyawan massal dari CSV (FR-EMP-08), all-or-nothing: satu baris salah → tidak ada yang disimpan.
 * Tiap karyawan mendapat penugasan utama DEFINITIF mulai join_date.
 * shortcut: hanya CSV (fgetcsv); xlsx di luar scope — tambah bila HR benar-benar butuh, tanpa dependency baru bila bisa.
 * Catatan: aturan per kolom ditulis terpisah dari aksi buat karyawan (Tahap 2 dikerjakan paralel) — samakan bila berbeda.
 */
class ImportEmployees
{
    public const MAX_ROWS = 5000;

    public const COLUMNS = [
        'employee_number', 'full_name', 'nik_ktp', 'birth_place', 'birth_date', 'gender', 'religion', 'marital_status',
        'ptkp_status', 'employment_type', 'join_date', 'permanent_date', 'position_code', 'phone', 'address',
        'npwp', 'bank_name', 'bank_account', 'bpjs_kes_no', 'bpjs_tk_no',
    ];

    public const REQUIRED = ['employee_number', 'full_name', 'nik_ktp', 'employment_type', 'join_date', 'position_code'];

    /** @var list<array{row: int, column: string, message: string}> */
    private array $errors = [];

    /**
     * @return int jumlah karyawan yang dibuat
     *
     * @throws DomainError IMPORT_INVALID (422) dengan details.rows = [{row, column, message}]
     */
    public function handle(string $path, User $by, string $filename = ''): int
    {
        $this->errors = [];
        $rows = $this->read($path);
        $this->failIfErrors();

        $positions = Position::query()->whereIn('code', array_unique(array_column($rows, 'position_code')))->get()->keyBy('code');
        $takenNumbers = Employee::withTrashed()->whereIn('employee_number', array_column($rows, 'employee_number'))->pluck('employee_number')->flip();
        $takenNiks = Employee::withTrashed()->whereIn('nik_ktp_hash', array_map(fn ($r) => Employee::hashNik((string) $r['nik_ktp']), $rows))->pluck('nik_ktp_hash')->flip();
        $filledStructural = EmployeeAssignment::query()->activeOn(now(config('hcms.display_timezone'))->toDateString())
            ->where('type', AssignmentType::DEFINITIF)->whereIn('position_id', $positions->where('is_structural', true)->modelKeys())
            ->pluck('position_id')->flip();

        $seen = ['number' => [], 'nik' => [], 'position' => []];
        foreach ($rows as $line => $row) {
            $this->validateRow($line, $row);

            $number = (string) $row['employee_number'];
            $nik = Employee::hashNik((string) $row['nik_ktp']);
            $position = $positions->get((string) $row['position_code']);

            if ($takenNumbers->has($number) || isset($seen['number'][$number])) {
                $this->error($line, 'employee_number', __('Nomor induk karyawan sudah dipakai.'));
            }
            if ($row['nik_ktp'] !== null && ($takenNiks->has($nik) || isset($seen['nik'][$nik]))) {
                $this->error($line, 'nik_ktp', __('NIK KTP sudah terdaftar.'));
            }
            if ($row['position_code'] !== null && ! $position) {
                $this->error($line, 'position_code', __('Kode jabatan tidak ditemukan.'));
            }
            // FR-ORG-03: jabatan struktural maksimal satu pejabat definitif.
            if ($position?->is_structural && ($filledStructural->has($position->id) || isset($seen['position'][$position->id]))) {
                $this->error($line, 'position_code', __('Jabatan struktural ini sudah punya pejabat definitif.'));
            }
            $seen['number'][$number] = $seen['nik'][$nik] = true;
            if ($position) {
                $seen['position'][$position->id] = true;
            }
        }
        $this->failIfErrors();

        DB::transaction(function () use ($rows, $positions) {
            foreach ($rows as $row) {
                $this->create($row, $positions->get($row['position_code']));
            }
        });

        // Tanpa NIK/NPWP/rekening di log (data sensitif).
        activity()->causedBy($by)->event('imported')
            ->withProperties(['count' => count($rows), 'file' => $filename, 'employee_numbers' => array_column($rows, 'employee_number')])
            ->log('employee.import');

        return count($rows);
    }

    /** @return array<int, array<string, string|null>> baris data dikunci nomor baris file (header = 1) */
    private function read(string $path): array
    {
        $handle = fopen($path, 'r');
        $first = $handle ? (string) fgets($handle) : '';
        $first = $this->utf8(preg_replace('/^\xEF\xBB\xBF/', '', $first) ?? '');
        // Excel berlokal Indonesia menyimpan CSV dengan ';'.
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv($first, $delimiter, '"', ''));

        foreach (array_unique(array_diff_assoc($header, array_unique($header))) as $duplicate) {
            $this->error(1, $duplicate, __('Kolom muncul lebih dari sekali di header.'));
        }

        foreach (array_diff(self::REQUIRED, $header) as $missing) {
            $this->error(1, $missing, __('Kolom wajib tidak ada di header.'));
        }
        foreach (array_diff($header, self::COLUMNS) as $unknown) {
            $this->error(1, $unknown, __('Kolom tidak dikenal.'));
        }
        if ($this->errors || ! $handle) {
            return [];
        }

        $rows = [];
        $line = 1;
        while (($cells = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $line++;
            if ($cells === [null] || implode('', $cells) === '') {
                continue; // baris kosong
            }
            if (count($rows) >= self::MAX_ROWS) {
                $this->error($line, '-', __('Maksimal :max baris data per file.', ['max' => self::MAX_ROWS]));
                break;
            }
            if (count($cells) !== count($header)) {
                $this->error($line, '-', __('Jumlah kolom (:got) tidak sama dengan header (:want).', ['got' => count($cells), 'want' => count($header)]));

                continue;
            }
            $row = array_fill_keys(self::COLUMNS, null);
            foreach (array_combine($header, $cells) as $column => $value) {
                $value = $this->utf8(trim((string) $value));
                $row[$column] = $value === '' ? null : $value;
            }
            $rows[$line] = $row;
        }
        fclose($handle);

        if (! $rows && ! $this->errors) {
            $this->error(2, '-', __('File tidak berisi baris data.'));
        }

        return $rows;
    }

    /** @param  array<string, string|null>  $row */
    private function validateRow(int $line, array $row): void
    {
        $validator = Validator::make($row, [
            'employee_number' => ['required', 'string', 'max:30'],
            'full_name' => ['required', 'string', 'max:255'],
            'nik_ktp' => ['required', 'digits:16'],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'religion' => ['nullable', 'string', 'max:30'],
            'marital_status' => ['nullable', 'string', 'max:20'],
            'ptkp_status' => ['nullable', Rule::enum(PtkpStatus::class)],
            'employment_type' => ['required', Rule::enum(EmploymentType::class)],
            'join_date' => ['required', 'date_format:Y-m-d'],
            'permanent_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:join_date'],
            'position_code' => ['required', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'npwp' => ['nullable', 'regex:/^\d{15,16}$/'],
            'bank_name' => ['nullable', 'string', 'max:50'],
            'bank_account' => ['nullable', 'regex:/^\d{5,30}$/'],
            'bpjs_kes_no' => ['nullable', 'string', 'max:30'],
            'bpjs_tk_no' => ['nullable', 'string', 'max:30'],
        ]);

        foreach ($validator->errors()->messages() as $column => $messages) {
            $this->error($line, $column, $messages[0]);
        }
    }

    /** @param  array<string, string|null>  $row */
    private function create(array $row, Position $position): void
    {
        $employee = Employee::query()->create([
            ...array_intersect_key($row, array_flip([
                'employee_number', 'full_name', 'birth_place', 'birth_date', 'gender', 'religion', 'marital_status',
                'employment_type', 'join_date', 'permanent_date', 'phone', 'address', 'bank_name', 'bpjs_kes_no', 'bpjs_tk_no',
            ])),
            'ptkp_status' => $row['ptkp_status'] ?? PtkpStatus::TK0->value,
            'nik_ktp_enc' => $row['nik_ktp'],
            'nik_ktp_hash' => Employee::hashNik((string) $row['nik_ktp']),
            'npwp_enc' => $row['npwp'],
            'bank_account_enc' => $row['bank_account'],
            'status' => 'ACTIVE',
        ]);

        $employee->assignments()->create([
            'position_id' => $position->id,
            'type' => AssignmentType::DEFINITIF,
            'is_primary' => true,
            'effective_from' => $row['join_date'],
        ]);
    }

    /** File dari Excel Windows sering ANSI (Windows-1252), bukan UTF-8; PostgreSQL & JSON menolak byte non-UTF-8. */
    private function utf8(string $value): string
    {
        return mb_check_encoding($value, 'UTF-8') ? $value : mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
    }

    private function error(int $row, string $column, string $message): void
    {
        $this->errors[] = ['row' => $row, 'column' => $column, 'message' => $message];
    }

    private function failIfErrors(): void
    {
        if ($this->errors) {
            throw new DomainError('IMPORT_INVALID', __('Import dibatalkan: :count kesalahan ditemukan, tidak ada data yang disimpan.', ['count' => count($this->errors)]), 422, ['rows' => $this->errors]);
        }
    }
}
