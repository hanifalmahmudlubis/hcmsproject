<x-layouts.app :title="__('Lokasi Kerja')">
    <x-ui.page-header :title="__('Lokasi Kerja')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Lokasi Kerja') => null]" />
    @include('attendance.masters.nav')
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('Daftar lokasi')" class="lg:col-span-2">
            @if ($locations->isEmpty())
                <x-ui.empty-state :title="__('Belum ada lokasi kerja')" />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <caption class="sr-only">{{ __('Daftar lokasi') }}</caption>
                        <thead class="text-left text-gray-600">
                            <tr>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Nama') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Koordinat') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Radius') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Zona waktu') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Status') }}</th>
                                <th scope="col" class="py-2"><span class="sr-only">{{ __('Aksi') }}</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($locations as $l)
                                <tr>
                                    <td class="py-2 pr-4 font-medium text-gray-900">{{ $l->name }}</td>
                                    <td class="py-2 pr-4 tabular-nums">{{ $l->latitude }}, {{ $l->longitude }}</td>
                                    <td class="py-2 pr-4">{{ $l->radius_m }} m</td>
                                    <td class="py-2 pr-4">{{ $l->timezone }}</td>
                                    <td class="py-2 pr-4"><x-ui.badge :color="$l->is_active ? 'success' : 'gray'">{{ $l->is_active ? __('Aktif') : __('Nonaktif') }}</x-ui.badge></td>
                                    <td class="py-2"><a href="{{ route('work-locations.edit', $l) }}" class="text-primary-600 hover:underline">{{ __('Ubah') }}<span class="sr-only"> {{ $l->name }}</span></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card :title="$editing ? __('Ubah lokasi') : __('Tambah lokasi')">
            <form method="POST" action="{{ $editing ? route('work-locations.update', $editing) : route('work-locations.store') }}" class="grid gap-4"
                x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                @if ($editing) @method('PATCH') @endif
                <x-ui.input name="name" :label="__('Nama')" :value="$editing?->name" required maxlength="255" />
                <x-ui.input name="latitude" :label="__('Latitude')" :value="$editing?->latitude" required inputmode="decimal" />
                <x-ui.input name="longitude" :label="__('Longitude')" :value="$editing?->longitude" required inputmode="decimal" />
                <x-ui.input type="number" name="radius_m" :label="__('Radius (meter)')" :value="$editing?->radius_m ?? 150" required min="10" />
                <x-ui.input name="timezone" :label="__('Zona waktu')" :value="$editing?->timezone ?? config('hcms.display_timezone')" required list="timezones" :hint="__('Mis. Asia/Jakarta, Asia/Makassar, Asia/Jayapura')" />
                <datalist id="timezones">@foreach (['Asia/Jakarta', 'Asia/Pontianak', 'Asia/Makassar', 'Asia/Jayapura'] as $tzOpt)<option value="{{ $tzOpt }}">@endforeach</datalist>
                <div class="flex items-center gap-2">
                    <input type="hidden" name="is_active" value="0">
                    <input id="is_active" type="checkbox" name="is_active" value="1" class="size-5" @checked(old('is_active', $editing?->is_active ?? true))>
                    <label for="is_active" class="text-sm text-gray-900">{{ __('Aktif') }}</label>
                </div>
                <div class="flex gap-2">
                    <x-ui.button x-bind:disabled="busy">{{ $editing ? __('Simpan perubahan') : __('Tambah') }}</x-ui.button>
                    @if ($editing)<x-ui.button variant="secondary" :href="route('work-locations.index')">{{ __('Batal') }}</x-ui.button>@endif
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
