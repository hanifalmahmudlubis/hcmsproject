{{-- Form buat/ubah karyawan. $employee = model (baru atau ada). --}}
@php
    $isNew = ! $employee->exists;
    $date = fn ($d) => $d?->toDateString();
    $enumOptions = fn (string $enum) => collect($enum::cases())->mapWithKeys(fn ($c) => [$c->value => $c->value])->all();
@endphp
<form method="POST" action="{{ $isNew ? route('employees.store') : route('employees.update', $employee) }}" class="space-y-6"
    x-data="{ busy: false }" x-on:submit="busy = true">
    @csrf
    @unless ($isNew) @method('PATCH') @endunless

    <x-ui.card :title="__('Data pribadi')">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.input name="employee_number" :label="__('NIK Karyawan')" :value="$employee->employee_number" required />
            <x-ui.input name="full_name" :label="__('Nama lengkap')" :value="$employee->full_name" required />
            <x-ui.input name="nik_ktp" :label="__('NIK KTP')" inputmode="numeric" maxlength="16" :value="$employee->nik_ktp_enc" :hint="__('16 digit, disimpan terenkripsi.')" />
            <x-ui.input name="birth_place" :label="__('Tempat lahir')" :value="$employee->birth_place" />
            <x-ui.input name="birth_date" type="date" :label="__('Tanggal lahir')" :value="$date($employee->birth_date)" />
            @include('employees.partials.select', ['name' => 'gender', 'label' => __('Jenis kelamin'), 'value' => $employee->gender?->value, 'placeholder' => '—',
                'options' => ['M' => __('Laki-laki'), 'F' => __('Perempuan')]])
            <x-ui.input name="religion" :label="__('Agama')" :value="$employee->religion" />
            <x-ui.input name="marital_status" :label="__('Status nikah')" :value="$employee->marital_status" />
            <x-ui.input name="phone" type="tel" :label="__('Telepon')" :value="$employee->phone" />
            <x-ui.input name="address" :label="__('Alamat')" :value="$employee->address" />
        </div>
    </x-ui.card>

    <x-ui.card :title="__('Kepegawaian')">
        <div class="grid gap-4 sm:grid-cols-2">
            @include('employees.partials.select', ['name' => 'employment_type', 'label' => __('Status kepegawaian'), 'required' => true, 'value' => $employee->employment_type?->value,
                'options' => ['PERMANENT' => __('Tetap'), 'CONTRACT' => __('PKWT'), 'OUTSOURCE' => __('Outsourcing'), 'INTERN' => __('Magang')]])
            <x-ui.input name="join_date" type="date" :label="__('Tanggal masuk')" :value="$date($employee->join_date)" required />
            <x-ui.input name="permanent_date" type="date" :label="__('Tanggal pengangkatan')" :value="$date($employee->permanent_date)" />
            @unless ($isNew)
                @include('employees.partials.select', ['name' => 'status', 'label' => __('Status'), 'required' => true, 'value' => $employee->status?->value,
                    'options' => ['ACTIVE' => __('Aktif'), 'INACTIVE' => __('Nonaktif'), 'TERMINATED' => __('Berhenti')]])
                <x-ui.input name="end_date" type="date" :label="__('Tanggal berakhir')" :value="$date($employee->end_date)" :hint="__('Wajib bila status Nonaktif/Berhenti.')" />
            @endunless
        </div>
    </x-ui.card>

    <x-ui.card :title="__('Data payroll')">
        <div class="grid gap-4 sm:grid-cols-2">
            @include('employees.partials.select', ['name' => 'ptkp_status', 'label' => __('Status PTKP'), 'required' => true, 'value' => $employee->ptkp_status?->value ?? 'TK/0',
                'options' => $enumOptions(\App\Domain\Employee\Enums\PtkpStatus::class)])
            <x-ui.input name="npwp" :label="__('NPWP')" :value="$employee->npwp_enc" />
            <x-ui.input name="bank_name" :label="__('Bank')" :value="$employee->bank_name" />
            <x-ui.input name="bank_account" :label="__('No. rekening')" inputmode="numeric" :value="$employee->bank_account_enc" />
            <x-ui.input name="bpjs_kes_no" :label="__('No. BPJS Kesehatan')" :value="$employee->bpjs_kes_no" />
            <x-ui.input name="bpjs_tk_no" :label="__('No. BPJS Ketenagakerjaan')" :value="$employee->bpjs_tk_no" />
        </div>
    </x-ui.card>

    <div class="flex justify-end gap-2">
        <x-ui.button variant="secondary" :href="$isNew ? route('employees.index') : route('employees.show', $employee)">{{ __('Batal') }}</x-ui.button>
        <x-ui.button x-bind:disabled="busy">{{ __('Simpan') }}</x-ui.button>
    </div>
</form>
