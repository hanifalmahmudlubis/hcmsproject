@php
    $dayNames = [1 => __('Sen'), 2 => __('Sel'), 3 => __('Rab'), 4 => __('Kam'), 5 => __('Jum'), 6 => __('Sab'), 7 => __('Min')];
    $selectedDays = array_map('intval', old('work_days', $editing?->work_days ?? [1, 2, 3, 4, 5]));
@endphp
<x-layouts.app :title="__('Jadwal Kerja')">
    <x-ui.page-header :title="__('Jadwal Kerja')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Jadwal Kerja') => null]" />
    @include('attendance.masters.nav')
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('Daftar jadwal')" class="lg:col-span-2">
            @if ($schedules->isEmpty())
                <x-ui.empty-state :title="__('Belum ada jadwal kerja')" />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <caption class="sr-only">{{ __('Daftar jadwal') }}</caption>
                        <thead class="text-left text-gray-600">
                            <tr>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Nama') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Hari kerja') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Jam') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Toleransi telat') }}</th>
                                <th scope="col" class="py-2"><span class="sr-only">{{ __('Aksi') }}</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($schedules as $s)
                                <tr>
                                    <td class="py-2 pr-4 font-medium text-gray-900">{{ $s->name }}</td>
                                    <td class="py-2 pr-4">{{ collect($s->work_days)->map(fn ($d) => $dayNames[(int) $d] ?? $d)->implode(', ') }}</td>
                                    <td class="py-2 pr-4 tabular-nums">{{ substr($s->start_time, 0, 5) }} – {{ substr($s->end_time, 0, 5) }}
                                        @if ($s->end_time <= $s->start_time)<x-ui.badge color="info">{{ __('Shift malam') }}</x-ui.badge>@endif</td>
                                    <td class="py-2 pr-4">{{ $s->late_tolerance_min }} {{ __('menit') }}</td>
                                    <td class="py-2"><a href="{{ route('work-schedules.edit', $s) }}" class="text-primary-600 hover:underline">{{ __('Ubah') }}<span class="sr-only"> {{ $s->name }}</span></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card :title="$editing ? __('Ubah jadwal') : __('Tambah jadwal')">
            <form method="POST" action="{{ $editing ? route('work-schedules.update', $editing) : route('work-schedules.store') }}" class="grid gap-4"
                x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                @if ($editing) @method('PATCH') @endif
                <x-ui.input name="name" :label="__('Nama')" :value="$editing?->name" required maxlength="255" />
                <fieldset>
                    <legend class="block text-sm font-medium text-gray-900">{{ __('Hari kerja') }} <span class="text-danger-600" aria-hidden="true">*</span></legend>
                    <div class="mt-1 flex flex-wrap gap-3">
                        @foreach ($dayNames as $iso => $name)
                            <label class="flex min-h-11 items-center gap-1 text-sm sm:min-h-0">
                                <input type="checkbox" name="work_days[]" value="{{ $iso }}" class="size-5" @checked(in_array($iso, $selectedDays, true))> {{ $name }}
                            </label>
                        @endforeach
                    </div>
                    @if ($errors->has('work_days') || $errors->has('work_days.*'))
                        <p class="mt-1 text-sm text-danger-600">{{ $errors->first('work_days') ?: $errors->first('work_days.*') }}</p>
                    @endif
                </fieldset>
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input type="time" name="start_time" :label="__('Jam masuk')" :value="$editing ? substr($editing->start_time, 0, 5) : '07:30'" required />
                    <x-ui.input type="time" name="end_time" :label="__('Jam pulang')" :value="$editing ? substr($editing->end_time, 0, 5) : '16:30'" required />
                </div>
                <p class="-mt-2 text-xs text-gray-600">{{ __('Jam pulang lebih kecil dari jam masuk = shift malam (lintas tanggal).') }}</p>
                <x-ui.input type="number" name="late_tolerance_min" :label="__('Toleransi telat (menit)')" :value="$editing?->late_tolerance_min ?? 0" required min="0" max="240" />
                <div class="flex gap-2">
                    <x-ui.button x-bind:disabled="busy">{{ $editing ? __('Simpan perubahan') : __('Tambah') }}</x-ui.button>
                    @if ($editing)<x-ui.button variant="secondary" :href="route('work-schedules.index')">{{ __('Batal') }}</x-ui.button>@endif
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
