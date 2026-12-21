@php
    $now = now($tz)->locale('id');
    $mode = ! $today?->check_in_at ? 'in' : (! $today->check_out_at ? 'out' : 'done');
    $schedule = $employee->workSchedule;
    $showNote = $errors->has('note') || filled(old('note'));
@endphp
<x-layouts.app :title="__('Check-in / Check-out')">
    <x-ui.page-header :title="__('Check-in / Check-out')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Absensi') => null]" />

    <div class="mx-auto grid max-w-md gap-4">
        @if (session('status'))<x-ui.alert type="success">{{ session('status') }}</x-ui.alert>@endif
        @error('attendance')<x-ui.alert type="danger">{{ $message }}</x-ui.alert>@enderror

        <x-ui.card>
            <div class="flex items-baseline justify-between gap-2">
                <p class="text-sm text-gray-700">{{ $now->translatedFormat('l, d M Y') }}</p>
                <p class="text-2xl font-semibold tabular-nums text-gray-900" title="{{ __('Jam server') }}">{{ $now->format('H:i') }}</p>
            </div>
            <p class="mt-1 text-xs text-gray-600">{{ __('Waktu absen dicatat dari jam server (:tz), bukan jam perangkat.', ['tz' => $tz]) }}</p>
            <dl class="mt-3 grid grid-cols-2 gap-2 text-sm">
                <dt class="text-gray-600">{{ __('Jadwal') }}</dt>
                <dd class="text-gray-900">{{ $schedule ? substr($schedule->start_time, 0, 5).' – '.substr($schedule->end_time, 0, 5) : __('Belum diatur') }}</dd>
                <dt class="text-gray-600">{{ __('Lokasi kerja') }}</dt>
                <dd class="text-gray-900">{{ $employee->workLocation?->name ?? __('Lokasi aktif terdekat') }}</dd>
                <dt class="text-gray-600">{{ __('Status hari ini') }}</dt>
                <dd>
                    @if ($today?->status)<x-ui.badge :status="$today->status->value" />@else<span class="text-gray-900">{{ __('Belum absen') }}</span>@endif
                </dd>
                @if ($today?->check_in_at)
                    <dt class="text-gray-600">{{ __('Masuk') }}</dt>
                    <dd class="text-gray-900">{{ $today->check_in_at->setTimezone($tz)->format('H:i') }}
                        @if ($today->check_in_distance_m !== null)<span class="text-gray-600">({{ $today->check_in_distance_m }} m)</span>@endif</dd>
                @endif
                @if ($today?->check_out_at)
                    <dt class="text-gray-600">{{ __('Pulang') }}</dt>
                    <dd class="text-gray-900">{{ $today->check_out_at->setTimezone($tz)->format('H:i') }}</dd>
                @endif
                @if ($today?->location_status)
                    <dt class="text-gray-600">{{ __('Status lokasi') }}</dt>
                    <dd class="text-gray-900">{{ $today->location_status->label() }}</dd>
                @endif
            </dl>
        </x-ui.card>

        @if ($mode === 'done')
            <x-ui.alert type="info">{{ __('Anda sudah check-in dan check-out hari ini.') }}
                <a href="{{ route('attendance-corrections.create') }}" class="underline">{{ __('Ajukan koreksi') }}</a></x-ui.alert>
        @else
            <x-ui.card>
                {{-- GPS dari Geolocation API browser; kamera via input file capture. Tanpa dependency JS tambahan. --}}
                <form method="POST" enctype="multipart/form-data" class="grid gap-4"
                    action="{{ $mode === 'in' ? route('attendance.check-in.store') : route('attendance.check-out.store') }}"
                    x-data="{
                        busy: false, gps: 'loading', gpsError: '', lat: '', lng: '', acc: '', photo: false,
                        photoRequired: {{ $photoRequired ? 'true' : 'false' }},
                        locate() {
                            if (! navigator.geolocation) { this.gps = 'error'; this.gpsError = @js(__('Browser ini tidak mendukung GPS. Gunakan browser lain di HP.')); return; }
                            this.gps = 'loading';
                            navigator.geolocation.getCurrentPosition(
                                (p) => { this.lat = p.coords.latitude; this.lng = p.coords.longitude; this.acc = Math.round(p.coords.accuracy); this.gps = 'ready'; },
                                (e) => { this.gps = 'error'; this.gpsError = e.code === 1
                                    ? @js(__('Izin lokasi ditolak. Aktifkan izin lokasi untuk situs ini di pengaturan browser (ikon gembok di bilah alamat), lalu tekan Coba lagi.'))
                                    : (e.code === 3 ? @js(__('GPS terlalu lama merespons. Pastikan GPS aktif, lalu coba lagi.')) : @js(__('Lokasi tidak dapat ditentukan. Pastikan GPS aktif, lalu coba lagi.'))); },
                                { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
                        },
                        get ready() { return this.gps === 'ready' && (this.photo || ! this.photoRequired); },
                    }"
                    x-init="locate()" x-on:submit="busy = true">
                    @csrf
                    <input type="hidden" name="latitude" x-bind:value="lat">
                    <input type="hidden" name="longitude" x-bind:value="lng">
                    <input type="hidden" name="accuracy" x-bind:value="acc">

                    <div aria-live="polite" class="text-sm">
                        <p x-show="gps === 'loading'" class="text-gray-700">{{ __('Mengambil lokasi GPS…') }}</p>
                        <p x-show="gps === 'ready'" x-cloak class="text-success-600">{{ __('Lokasi didapat') }} (<span x-text="'±' + acc + ' m'"></span>)</p>
                        <div x-show="gps === 'error'" x-cloak>
                            <x-ui.alert type="danger"><span x-text="gpsError"></span></x-ui.alert>
                            <x-ui.button type="button" variant="secondary" size="sm" class="mt-2" x-on:click="locate()">{{ __('Coba lagi') }}</x-ui.button>
                        </div>
                        <noscript><x-ui.alert type="danger">{{ __('Aktifkan JavaScript agar lokasi GPS dapat dibaca.') }}</x-ui.alert></noscript>
                        @if ($errors->hasAny(['latitude', 'longitude', 'accuracy']))
                            <p class="mt-1 text-danger-600">{{ $errors->first('latitude') ?: $errors->first('longitude') ?: $errors->first('accuracy') }}</p>
                        @endif
                    </div>

                    <div>
                        <label for="photo" class="block text-sm font-medium text-gray-900">
                            {{ __('Foto selfie') }} @if ($photoRequired)<span class="text-danger-600" aria-hidden="true">*</span>@endif
                        </label>
                        <input id="photo" name="photo" type="file" accept="image/*" capture="user" @if ($photoRequired) required @endif
                            x-on:change="photo = $event.target.files.length > 0"
                            @error('photo') aria-invalid="true" aria-describedby="photo-error" @enderror
                            class="mt-1 block w-full text-base text-gray-900 file:mr-3 file:min-h-11 file:rounded-md file:border-0 file:bg-gray-100 file:px-4 file:py-2">
                        <p class="mt-1 text-xs text-gray-600">{{ __('Maks. 5 MB. Foto disimpan privat.') }}</p>
                        @error('photo')<p id="photo-error" class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                    </div>

                    <div x-data="{ open: @js($showNote) }">
                        <button type="button" x-show="! open" class="text-sm text-primary-600 underline" x-on:click="open = true">{{ __('Di luar area / GPS kurang akurat? Isi alasan') }}</button>
                        <div x-show="open" @if (! $showNote) x-cloak @endif>
                            <label for="note" class="block text-sm font-medium text-gray-900">
                                {{ __('Alasan / catatan') }} @if ($errors->has('note'))<span class="text-danger-600" aria-hidden="true">*</span>@endif
                            </label>
                            <textarea id="note" name="note" rows="3" maxlength="500" @if ($errors->has('note')) required aria-invalid="true" aria-describedby="note-error" @endif
                                class="mt-1 block w-full rounded-md border px-3 py-2 text-base shadow-sm focus:outline-2 focus:outline-primary-600 {{ $errors->has('note') ? 'border-danger-600' : 'border-gray-300' }}">{{ old('note') }}</textarea>
                            @error('note')<p id="note-error" class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <x-ui.button size="lg" class="w-full" x-bind:disabled="busy || ! ready" x-bind:aria-busy="busy">
                        {{ $mode === 'in' ? __('CHECK-IN') : __('CHECK-OUT') }}
                    </x-ui.button>
                </form>
            </x-ui.card>
        @endif

        <p class="text-center text-sm"><a href="{{ route('attendance.index') }}" class="text-primary-600 underline">{{ __('Lihat riwayat kehadiran') }}</a></p>
    </div>
</x-layouts.app>
