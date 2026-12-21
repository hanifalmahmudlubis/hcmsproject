<x-layouts.app :title="__('Komponen Payroll')">
    <x-ui.page-header :title="__('Komponen Payroll')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Komponen Payroll') => null]">
        <x-slot:actions><x-ui.button variant="secondary" :href="route('payroll.settings.index')">{{ __('Tarif & pengaturan') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('Daftar komponen')" class="lg:col-span-2">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <caption class="sr-only">{{ __('Daftar komponen payroll') }}</caption>
                    <thead class="text-left text-gray-600">
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Kode') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Nama') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Jenis') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Kena pajak') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Status') }}</th>
                            <th scope="col" class="py-2"><span class="sr-only">{{ __('Aksi') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($components as $c)
                            <tr>
                                <td class="py-2 pr-4 font-mono text-xs">{{ $c->code }}</td>
                                <td class="py-2 pr-4 font-medium text-gray-900">{{ $c->name }}@if ($c->calculator_class) <span class="text-xs font-normal text-gray-500">({{ __('sistem') }})</span>@endif</td>
                                <td class="py-2 pr-4">{{ $c->kind->value }}</td>
                                <td class="py-2 pr-4">{{ $c->is_taxable ? __('Ya') : __('Tidak') }}</td>
                                <td class="py-2 pr-4">{{ $c->is_active ? __('Aktif') : __('Nonaktif') }}</td>
                                <td class="py-2"><a href="{{ route('payroll.components.edit', $c) }}" class="text-primary-600 hover:underline">{{ __('Ubah') }}<span class="sr-only"> {{ $c->name }}</span></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        <x-ui.card :title="$editing ? __('Ubah komponen') : __('Tambah komponen')">
            <form method="POST" action="{{ $editing ? route('payroll.components.update', $editing) : route('payroll.components.store') }}" class="grid gap-4"
                x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                @if ($editing) @method('PATCH') @endif
                <x-ui.input name="code" :label="__('Kode')" :value="$editing?->code" required maxlength="30" :hint="__('Huruf besar, angka, garis bawah. Contoh: T_TRANSPORT')" />
                <x-ui.input name="name" :label="__('Nama')" :value="$editing?->name" required maxlength="255" />
                @include('employees.partials.select', ['name' => 'kind', 'label' => __('Jenis'), 'required' => true, 'value' => $editing?->kind->value,
                    'options' => ['EARNING' => __('Pendapatan'), 'DEDUCTION' => __('Potongan'), 'EMPLOYER' => __('Ditanggung perusahaan')]])
                <x-ui.input type="number" name="sort_order" :label="__('Urutan')" :value="$editing?->sort_order" min="0" max="9999" />
                <input type="hidden" name="is_taxable" value="0">
                <label class="flex items-center gap-2 text-sm text-gray-900">
                    <input type="checkbox" name="is_taxable" value="1" class="rounded border-gray-300" @checked(old('is_taxable', $editing?->is_taxable))>
                    {{ __('Kena pajak (PPh 21)') }}
                </label>
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm text-gray-900">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300" @checked(old('is_active', $editing?->is_active ?? true))>
                    {{ __('Aktif') }}
                </label>
                <div class="flex gap-2">
                    <x-ui.button x-bind:disabled="busy">{{ $editing ? __('Simpan perubahan') : __('Tambah') }}</x-ui.button>
                    @if ($editing)<x-ui.button variant="secondary" :href="route('payroll.components.index')">{{ __('Batal') }}</x-ui.button>@endif
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
