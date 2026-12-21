@php $types = collect(\App\Domain\Attendance\Enums\HolidayType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all(); @endphp
<x-layouts.app :title="__('Hari Libur')">
    <x-ui.page-header :title="__('Hari Libur')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Hari Libur') => null]" />
    @include('attendance.masters.nav')
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('Kalender libur :year', ['year' => $year])" class="lg:col-span-2">
            <form method="GET" action="{{ route('holidays.index') }}" class="mb-4 flex items-end gap-2">
                <x-ui.input type="number" name="year" :label="__('Tahun')" :value="$year" min="2000" max="2100" />
                <x-ui.button variant="secondary">{{ __('Tampilkan') }}</x-ui.button>
            </form>
            @if ($holidays->isEmpty())
                <x-ui.empty-state :title="__('Belum ada hari libur di tahun ini')" />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <caption class="sr-only">{{ __('Kalender libur :year', ['year' => $year]) }}</caption>
                        <thead class="text-left text-gray-600">
                            <tr>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Tanggal') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Nama') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Jenis') }}</th>
                                <th scope="col" class="py-2"><span class="sr-only">{{ __('Aksi') }}</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($holidays as $h)
                                <tr>
                                    <td class="py-2 pr-4 whitespace-nowrap">{{ $h->date->locale('id')->translatedFormat('D, d M Y') }}</td>
                                    <td class="py-2 pr-4 font-medium text-gray-900">{{ $h->name }}</td>
                                    <td class="py-2 pr-4">{{ $h->type->label() }}</td>
                                    <td class="py-2">
                                        <div class="flex items-center gap-3">
                                            <a href="{{ route('holidays.edit', $h) }}" class="text-primary-600 hover:underline">{{ __('Ubah') }}<span class="sr-only"> {{ $h->name }}</span></a>
                                            <form method="POST" action="{{ route('holidays.destroy', $h) }}" x-data x-on:submit="if (! confirm(@js(__('Hapus hari libur ini?')))) $event.preventDefault()">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-danger-600 hover:underline">{{ __('Hapus') }}<span class="sr-only"> {{ $h->name }}</span></button>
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

        <x-ui.card :title="$editing ? __('Ubah hari libur') : __('Tambah hari libur')">
            <form method="POST" action="{{ $editing ? route('holidays.update', $editing) : route('holidays.store') }}" class="grid gap-4"
                x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                @if ($editing) @method('PATCH') @endif
                <x-ui.input type="date" name="date" :label="__('Tanggal')" :value="$editing?->date->toDateString()" required />
                <x-ui.input name="name" :label="__('Nama')" :value="$editing?->name" required maxlength="255" />
                @include('employees.partials.select', ['name' => 'type', 'label' => __('Jenis'), 'required' => true, 'value' => $editing?->type->value, 'options' => $types])
                <div class="flex gap-2">
                    <x-ui.button x-bind:disabled="busy">{{ $editing ? __('Simpan perubahan') : __('Tambah') }}</x-ui.button>
                    @if ($editing)<x-ui.button variant="secondary" :href="route('holidays.index')">{{ __('Batal') }}</x-ui.button>@endif
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
