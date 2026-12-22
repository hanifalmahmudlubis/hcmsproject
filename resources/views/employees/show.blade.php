@php
    $mask = fn (?string $v) => $v === null ? '—' : ($canManage ? $v : '****'.substr($v, -4));
    $fmtDate = fn ($d) => $d ? $d->translatedFormat('j M Y') : '—';
    $row = fn (string $label, ?string $value) => ['label' => $label, 'value' => $value ?: '—'];
@endphp
<x-layouts.app :title="$employee->full_name">
    <x-ui.page-header :title="$employee->full_name" :description="$employee->employee_number"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Karyawan') => auth()->user()->can('employee.view') ? route('employees.index') : null, $employee->full_name => null]">
        <x-slot:actions>
            @if ($canViewFamily)<x-ui.button variant="secondary" :href="route('employees.family', $employee)">{{ __('Data Keluarga') }}</x-ui.button>@endif
            @if ($canManage)<x-ui.button :href="route('employees.edit', $employee)">{{ __('Ubah') }}</x-ui.button>@endif
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="mb-6">
        <div class="flex flex-wrap items-center gap-4">
            <x-ui.avatar :name="$employee->full_name" class="size-16 text-xl" />
            <div class="min-w-0 flex-1">
                <p class="text-lg font-semibold">{{ $current?->position->name ?? __('Belum ada jabatan') }}</p>
                <p class="text-sm text-gray-600">{{ $current?->position->orgUnit->name ?? '—' }}</p>
            </div>
            @include('employees.partials.status-badge', ['status' => $employee->status])
        </div>
    </x-ui.card>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card :title="__('Kepegawaian')">
            <dl class="grid gap-3 sm:grid-cols-2 text-sm">
                @foreach ([
                    $row(__('Status'), null),
                    $row(__('Jabatan'), $current?->position->name),
                    $row(__('Unit'), $current?->position->orgUnit->name),
                    $row(__('Atasan langsung'), $supervisor?->full_name),
                    $row(__('Status kepegawaian'), $employee->employment_type->value),
                    $row(__('Tanggal masuk'), $fmtDate($employee->join_date)),
                    $row(__('Tanggal pengangkatan'), $fmtDate($employee->permanent_date)),
                    $row(__('Tanggal berakhir'), $fmtDate($employee->end_date)),
                ] as $i => $item)
                    <div><dt class="text-gray-600">{{ $item['label'] }}</dt>
                        <dd class="font-medium">@if ($i === 0)@include('employees.partials.status-badge', ['status' => $employee->status])@else{{ $item['value'] }}@endif</dd></div>
                @endforeach
            </dl>
        </x-ui.card>

        <x-ui.card :title="__('Data pribadi')">
            <dl class="grid gap-3 sm:grid-cols-2 text-sm">
                @foreach ([
                    $row(__('NIK KTP'), $mask($employee->nik_ktp_enc)),
                    $row(__('Tempat, tanggal lahir'), trim(($employee->birth_place ?? '').', '.$fmtDate($employee->birth_date), ', ')),
                    $row(__('Jenis kelamin'), $employee->gender ? ($employee->gender->value === 'M' ? __('Laki-laki') : __('Perempuan')) : null),
                    $row(__('Agama'), $employee->religion),
                    $row(__('Status nikah'), $employee->marital_status),
                    $row(__('Telepon'), $employee->phone),
                    $row(__('Alamat'), $employee->address),
                    $row(__('Status PTKP'), $employee->ptkp_status->value),
                    $row(__('NPWP'), $mask($employee->npwp_enc)),
                    $row(__('Rekening'), trim(($employee->bank_name ?? '').' '.$mask($employee->bank_account_enc))),
                ] as $item)
                    <div><dt class="text-gray-600">{{ $item['label'] }}</dt><dd class="font-medium break-words">{{ $item['value'] }}</dd></div>
                @endforeach
            </dl>
        </x-ui.card>
    </div>

    <x-ui.card :title="__('Riwayat jabatan')" class="mt-6">
        @if ($employee->assignments->isEmpty())
            <x-ui.empty-state icon="folder" :title="__('Belum ada riwayat jabatan')" />
        @else
            <ul class="divide-y divide-gray-200 text-sm">
                @foreach ($employee->assignments as $a)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span><span class="font-medium">{{ $a->position->name }}</span> · {{ $a->position->orgUnit->name }}
                            <x-ui.badge color="info">{{ $a->type->value }}</x-ui.badge>
                            @unless ($a->is_primary)<x-ui.badge>{{ __('Rangkap') }}</x-ui.badge>@endunless</span>
                        <span class="text-gray-600">{{ $fmtDate($a->effective_from) }} – {{ $a->effective_to ? $fmtDate($a->effective_to) : __('sekarang') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($canMutate)
            <form method="POST" action="{{ route('employees.assignments.store', $employee) }}" class="mt-4 grid gap-3 border-t border-gray-200 pt-4 sm:grid-cols-4 sm:items-end"
                x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                <h3 class="text-sm font-semibold sm:col-span-4">{{ __('Mutasi / promosi') }}</h3>
                @include('employees.partials.select', ['name' => 'position', 'label' => __('Jabatan baru'), 'required' => true, 'placeholder' => '—',
                    'options' => $positions->mapWithKeys(fn ($p) => [$p->code => $p->name.' ('.$p->code.')'])->all()])
                @include('employees.partials.select', ['name' => 'type', 'label' => __('Jenis'), 'value' => 'DEFINITIF',
                    'options' => ['DEFINITIF' => 'Definitif', 'PLT' => 'Plt', 'PJS' => 'Pjs']])
                <x-ui.input name="effective_from" type="date" :label="__('Berlaku mulai')" required />
                <x-ui.button x-bind:disabled="busy">{{ __('Simpan penugasan') }}</x-ui.button>
            </form>
        @endif
    </x-ui.card>

    @if ($salaries !== null)
        <x-ui.card :title="__('Riwayat gaji pokok')" class="mt-6">
            @if ($salaries->isEmpty())
                <x-ui.empty-state icon="banknotes" :title="__('Belum ada riwayat gaji')" />
            @else
                <ul class="divide-y divide-gray-200 text-sm">
                    @foreach ($salaries as $s)
                        <li class="flex flex-wrap justify-between gap-2 py-2">
                            <span class="font-medium tabular-nums">Rp {{ number_format($s->basic_salary, 0, ',', '.') }}</span>
                            <span class="text-gray-600">{{ __('mulai') }} {{ $fmtDate($s->effective_from) }}@if ($s->reason) · {{ $s->reason }}@endif</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            <form method="POST" action="{{ route('employees.salaries.store', $employee) }}" class="mt-4 grid gap-3 border-t border-gray-200 pt-4 sm:grid-cols-4 sm:items-end"
                x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                <x-ui.input name="basic_salary" type="number" min="0" step="1" :label="__('Gaji pokok (Rp)')" required />
                <x-ui.input name="effective_from" id="salary_effective_from" :label="__('Berlaku mulai')" type="date" required />
                <x-ui.input name="reason" :label="__('Alasan')" />
                <x-ui.button x-bind:disabled="busy">{{ __('Tambah') }}</x-ui.button>
            </form>
        </x-ui.card>
    @endif
</x-layouts.app>
