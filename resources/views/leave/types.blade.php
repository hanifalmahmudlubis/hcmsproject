<x-layouts.app :title="__('Jenis Cuti')">
    <x-ui.page-header :title="__('Jenis Cuti')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Jenis Cuti') => null]" />
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('Daftar jenis cuti')" class="lg:col-span-2">
            @if ($types->isEmpty())
                <x-ui.empty-state :title="__('Belum ada jenis cuti')" />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <caption class="sr-only">{{ __('Daftar jenis cuti') }}</caption>
                        <thead class="text-left text-gray-600">
                            <tr>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Kode') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Nama') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Kuota/tahun') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Potong saldo') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Dibayar') }}</th>
                                <th scope="col" class="py-2"><span class="sr-only">{{ __('Aksi') }}</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($types as $t)
                                <tr>
                                    <td class="py-2 pr-4 font-mono text-xs">{{ $t->code }}</td>
                                    <td class="py-2 pr-4 font-medium text-gray-900">{{ $t->name }}</td>
                                    <td class="py-2 pr-4 tabular-nums">{{ $t->annual_quota ?? '—' }}</td>
                                    <td class="py-2 pr-4">{{ $t->deducts_balance ? __('Ya') : __('Tidak') }}</td>
                                    <td class="py-2 pr-4">{{ $t->is_paid ? __('Ya') : __('Tidak') }}</td>
                                    <td class="py-2">
                                        <div class="flex items-center gap-3">
                                            <a href="{{ route('leave-types.edit', $t) }}" class="text-primary-600 hover:underline">{{ __('Ubah') }}<span class="sr-only"> {{ $t->name }}</span></a>
                                            <form method="POST" action="{{ route('leave-types.destroy', $t) }}" x-data x-on:submit="if (! confirm(@js(__('Hapus jenis cuti ini?')))) $event.preventDefault()">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-danger-600 hover:underline">{{ __('Hapus') }}<span class="sr-only"> {{ $t->name }}</span></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card :title="$editing ? __('Ubah jenis cuti') : __('Tambah jenis cuti')">
            <form method="POST" action="{{ $editing ? route('leave-types.update', $editing) : route('leave-types.store') }}" class="grid gap-4"
                x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                @if ($editing) @method('PATCH') @endif
                <x-ui.input name="code" :label="__('Kode')" :value="$editing?->code" required maxlength="30" :hint="__('Huruf besar, angka, garis bawah. Contoh: ANNUAL')" />
                <x-ui.input name="name" :label="__('Nama')" :value="$editing?->name" required maxlength="255" />
                <x-ui.input type="number" name="annual_quota" :label="__('Kuota per tahun (hari)')" :value="$editing?->annual_quota" min="0" max="365" :hint="__('Kosongkan bila tidak berbasis kuota.')" />
                <x-ui.input type="number" name="max_days_per_request" :label="__('Maks hari per pengajuan')" :value="$editing?->max_days_per_request" min="1" max="365" />
                <x-ui.input type="number" name="requires_attachment_after_days" :label="__('Lampiran wajib bila lebih dari (hari)')" :value="$editing?->requires_attachment_after_days" min="0" max="365" />
                <label class="flex items-center gap-2 text-sm text-gray-900">
                    <input type="checkbox" name="deducts_balance" value="1" class="rounded border-gray-300" @checked(old('deducts_balance', $editing?->deducts_balance))>
                    {{ __('Memotong saldo cuti') }}
                </label>
                <label class="flex items-center gap-2 text-sm text-gray-900">
                    <input type="checkbox" name="is_paid" value="1" class="rounded border-gray-300" @checked(old('is_paid', $editing?->is_paid ?? true))>
                    {{ __('Cuti dibayar') }}
                </label>
                <div class="flex gap-2">
                    <x-ui.button x-bind:disabled="busy">{{ $editing ? __('Simpan perubahan') : __('Tambah') }}</x-ui.button>
                    @if ($editing)<x-ui.button variant="secondary" :href="route('leave-types.index')">{{ __('Batal') }}</x-ui.button>@endif
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
