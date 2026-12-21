<?php

use App\Domain\Employee\Actions\ImportEmployees;
use App\Domain\Employee\Models\Employee;
use App\Domain\Organization\Models\Position;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

/** @param  list<array<string, string>>  $rows */
function importCsv(array $rows, string $delimiter = ',', string $prefix = ''): UploadedFile
{
    $header = ['employee_number', 'full_name', 'nik_ktp', 'employment_type', 'join_date', 'position_code', 'birth_date'];
    $lines = [implode($delimiter, $header)];
    foreach ($rows as $row) {
        $lines[] = implode($delimiter, array_map(fn ($c) => $row[$c] ?? '', $header));
    }

    return UploadedFile::fake()->createWithContent('karyawan.csv', $prefix.implode("\r\n", $lines)."\r\n");
}

function importRow(array $overrides = []): array
{
    static $n = 0;
    $n++;

    return [
        'employee_number' => 'IMP'.$n, 'full_name' => "Karyawan $n", 'nik_ktp' => str_pad((string) (3271000000000000 + $n), 16, '0'),
        'employment_type' => 'PERMANENT', 'join_date' => '2026-01-02', 'position_code' => 'STAF', 'birth_date' => '1990-05-01', ...$overrides,
    ];
}

beforeEach(function () {
    $this->staf = Position::factory()->create(['code' => 'STAF']);
    $this->kadiv = Position::factory()->structural(1)->create(['code' => 'KADIV']);
});

it('imports employees with a primary DEFINITIF assignment and an audit log', function () {
    Sanctum::actingAs(userWithRole('hr_admin'));
    $rows = [importRow(), importRow(['position_code' => 'KADIV'])];

    $this->postJson('/api/v1/employees/import', ['file' => importCsv($rows)])->assertCreated()->assertJsonPath('data.created', 2);

    $e = Employee::firstWhere('employee_number', $rows[1]['employee_number']);
    expect(Employee::count())->toBe(2)
        ->and($e->nik_ktp_enc)->toBe($rows[1]['nik_ktp'])
        ->and($e->nik_ktp_hash)->toBe(Employee::hashNik($rows[1]['nik_ktp']))
        ->and($e->assignments()->sole())->position_id->toBe($this->kadiv->id)->type->value->toBe('DEFINITIF')->is_primary->toBeTrue()
        ->and(Activity::where('description', 'employee.import')->sole()->properties['count'])->toBe(2);
    expect(json_encode(Activity::all()))->not->toContain($rows[0]['nik_ktp']);
});

it('accepts a UTF-8 BOM, semicolon delimiter and Windows-1252 text', function () {
    Sanctum::actingAs(userWithRole('hr_admin'));
    $row = importRow(['full_name' => mb_convert_encoding('José Müller', 'Windows-1252', 'UTF-8')]);

    $this->postJson('/api/v1/employees/import', ['file' => importCsv([$row], ';', "\xEF\xBB\xBF")])->assertCreated();
    expect(Employee::sole()->full_name)->toBe('José Müller');
});

it('saves nothing and reports every row error when one row is invalid', function () {
    Sanctum::actingAs(userWithRole('hr_admin'));
    $rows = [importRow(), importRow(['nik_ktp' => '123', 'join_date' => '02/01/2026', 'position_code' => 'NOPE'])];

    $res = $this->postJson('/api/v1/employees/import', ['file' => importCsv($rows)])->assertUnprocessable()
        ->assertJsonPath('error.code', 'IMPORT_INVALID');

    $errors = collect($res->json('error.details.rows'));
    expect(Employee::count())->toBe(0)
        ->and($errors->pluck('row')->unique()->all())->toBe([3])
        ->and($errors->pluck('column')->sort()->values()->all())->toBe(['join_date', 'nik_ktp', 'position_code']);
});

it('rejects duplicates inside the file and against the database', function () {
    Sanctum::actingAs(userWithRole('hr_admin'));
    Employee::factory()->create(['employee_number' => 'EXIST', 'nik_ktp_hash' => Employee::hashNik('3271999999999999')]);
    $first = importRow();
    $rows = [
        $first,
        importRow(['employee_number' => $first['employee_number'], 'nik_ktp' => $first['nik_ktp']]),
        importRow(['employee_number' => 'EXIST', 'nik_ktp' => '3271999999999999']),
        importRow(['position_code' => 'KADIV']),
        importRow(['position_code' => 'KADIV']),
    ];

    $errors = collect($this->postJson('/api/v1/employees/import', ['file' => importCsv($rows)])->assertUnprocessable()->json('error.details.rows'))
        ->map(fn ($e) => "{$e['row']}:{$e['column']}")->all();

    expect($errors)->toEqualCanonicalizing(['3:employee_number', '3:nik_ktp', '4:employee_number', '4:nik_ktp', '6:position_code'])
        ->and(Employee::count())->toBe(1);
});

it('reports header problems', function () {
    Sanctum::actingAs(userWithRole('hr_admin'));
    $file = UploadedFile::fake()->createWithContent('k.csv', "employee_number,full_name,foo,full_name\nA,B,C,D\n");

    $errors = collect($this->postJson('/api/v1/employees/import', ['file' => $file])->assertUnprocessable()->json('error.details.rows'));
    expect($errors->every(fn ($e) => $e['row'] === 1))->toBeTrue()
        ->and($errors->pluck('column')->all())->toContain('nik_ktp', 'foo', 'full_name');
});

it('rejects a file with only a header, or too many rows', function () {
    Sanctum::actingAs(userWithRole('hr_admin'));
    $this->postJson('/api/v1/employees/import', ['file' => importCsv([])])->assertUnprocessable()->assertJsonPath('error.code', 'IMPORT_INVALID');

    $rows = array_fill(0, ImportEmployees::MAX_ROWS + 1, importRow());
    $this->postJson('/api/v1/employees/import', ['file' => importCsv($rows)])->assertUnprocessable()
        ->assertJsonFragment(['message' => __('Maksimal :max baris data per file.', ['max' => ImportEmployees::MAX_ROWS])]);
    expect(Employee::count())->toBe(0);
});

it('validates the uploaded file', function () {
    Sanctum::actingAs(userWithRole('hr_admin'));

    $this->postJson('/api/v1/employees/import', [])->assertUnprocessable()->assertJsonValidationErrors(['file'], 'error.details');
    // Fake file melaporkan mime dari nama; isi biner tetap harus jadi 422 rapi, bukan 500 (JSON non-UTF-8).
    $this->postJson('/api/v1/employees/import', ['file' => UploadedFile::fake()->image('foto.csv')])
        ->assertUnprocessable()->assertJsonPath('error.code', 'IMPORT_INVALID');
    $this->postJson('/api/v1/employees/import', ['file' => UploadedFile::fake()->createWithContent('a.xlsx', 'x')])
        ->assertUnprocessable()->assertJsonValidationErrors(['file'], 'error.details');
    $this->postJson('/api/v1/employees/import', ['file' => UploadedFile::fake()->create('big.csv', 3000, 'text/csv')])
        ->assertUnprocessable()->assertJsonValidationErrors(['file'], 'error.details');
});

it('forbids import without employee.import', function () {
    Sanctum::actingAs(userWithRole('manager'));
    $this->postJson('/api/v1/employees/import', ['file' => importCsv([importRow()])])->assertForbidden();

    $this->actingAs(userWithRole('manager'))->get('/employees/import')->assertForbidden();
    $this->actingAs(userWithRole('manager'))->get('/employees/import/template')->assertForbidden();
});

it('runs the web flow: template, error table and success', function () {
    $hr = userWithRole('hr_admin');

    $this->actingAs($hr)->get('/employees/import')->assertOk();
    expect($this->actingAs($hr)->get('/employees/import/template')->assertOk()->streamedContent())
        ->toStartWith(implode(',', ImportEmployees::COLUMNS));

    $this->actingAs($hr)->post('/employees/import', ['file' => importCsv([importRow(['position_code' => 'NOPE'])])])
        ->assertUnprocessable()->assertSee('position_code')->assertSee(__('Kode jabatan tidak ditemukan.'));

    $this->actingAs($hr)->post('/employees/import', ['file' => importCsv([importRow()])])
        ->assertRedirect('/employees/import')->assertSessionHas('status');
    expect(Employee::count())->toBe(1);
});
