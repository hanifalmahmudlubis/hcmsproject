<x-layouts.app :title="__('Import Karyawan')">
    <x-ui.page-header :title="__('Import Karyawan')" :description="__('Unggah CSV. Semua baris harus valid — jika ada satu kesalahan, tidak ada data yang disimpan.')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Import Karyawan') => null]">
        <x-slot:actions><x-ui.button variant="secondary" :href="route('employees.import.template')">{{ __('Unduh template CSV') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6">
        @if ($summary)
            <x-ui.card :title="__('Kesalahan import')">
                <x-ui.alert type="danger" class="mb-4">{{ $summary }}</x-ui.alert>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <caption class="sr-only">{{ __('Kesalahan per baris') }}</caption>
                        <thead class="text-left text-gray-600">
                            <tr>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Baris') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Kolom') }}</th>
                                <th scope="col" class="py-2 font-medium">{{ __('Pesan') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($rowErrors as $error)
                                <tr>
                                    <td class="py-2 pr-4">{{ $error['row'] }}</td>
                                    <td class="py-2 pr-4 font-mono">{{ $error['column'] }}</td>
                                    <td class="py-2">{{ $error['message'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        @endif

        <x-ui.card :title="__('Unggah file')">
            <form method="POST" action="{{ route('employees.import.store') }}" enctype="multipart/form-data" class="grid gap-4"
                x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                <x-ui.input type="file" name="file" :label="__('File CSV')" accept=".csv,text/csv" required
                    :hint="__('Maks. 2 MB dan :max baris. Pemisah koma atau titik koma, UTF-8.', ['max' => \App\Domain\Employee\Actions\ImportEmployees::MAX_ROWS])" />
                <div><x-ui.button x-bind:disabled="busy">{{ __('Import') }}</x-ui.button></div>
            </form>
        </x-ui.card>

        <x-ui.card :title="__('Format kolom')">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="text-left text-gray-600">
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Kolom') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Wajib') }}</th>
                            <th scope="col" class="py-2 font-medium">{{ __('Format') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ([
                            'employee_number' => __('Nomor induk karyawan, unik, maks. 30 karakter'),
                            'full_name' => __('Nama lengkap'),
                            'nik_ktp' => __('16 digit, unik'),
                            'birth_place' => __('Teks'),
                            'birth_date' => 'YYYY-MM-DD',
                            'gender' => 'M / F',
                            'religion' => __('Teks'),
                            'marital_status' => __('Teks'),
                            'ptkp_status' => 'TK/0, TK/1, TK/2, TK/3, K/0, K/1, K/2, K/3 ('.__('default TK/0').')',
                            'employment_type' => 'PERMANENT / CONTRACT / OUTSOURCE / INTERN',
                            'join_date' => 'YYYY-MM-DD '.__('(juga tanggal mulai jabatan)'),
                            'permanent_date' => 'YYYY-MM-DD',
                            'position_code' => __('Kode jabatan yang sudah ada; ditugaskan DEFINITIF'),
                            'phone' => __('Teks'),
                            'address' => __('Teks'),
                            'npwp' => __('15–16 digit'),
                            'bank_name' => __('Teks'),
                            'bank_account' => __('5–30 digit'),
                            'bpjs_kes_no' => __('Teks'),
                            'bpjs_tk_no' => __('Teks'),
                        ] as $column => $format)
                            <tr>
                                <td class="py-2 pr-4 font-mono">{{ $column }}</td>
                                <td class="py-2 pr-4">{{ in_array($column, \App\Domain\Employee\Actions\ImportEmployees::REQUIRED) ? __('Ya') : __('Tidak') }}</td>
                                <td class="py-2">{{ $format }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
