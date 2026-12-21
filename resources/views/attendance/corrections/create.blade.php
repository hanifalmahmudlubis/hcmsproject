<x-layouts.app :title="__('Ajukan Koreksi Absen')">
    <x-ui.page-header :title="__('Ajukan Koreksi Absen')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Koreksi Absen') => route('attendance-corrections.index'), __('Ajukan') => null]" />

    <div class="mx-auto max-w-md">
        <x-ui.card>
            <form method="POST" action="{{ route('attendance-corrections.store') }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                <x-ui.input type="date" name="date" :label="__('Tanggal')" :value="$date" :max="$today" required />
                <p class="-mt-2 text-sm text-gray-600">{{ __('Isi jam yang ingin dikoreksi (minimal satu), waktu lokal lokasi kerja. Jam pulang lebih kecil dari jam masuk dianggap shift malam.') }}</p>
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input type="time" name="requested_in" :label="__('Jam masuk')" />
                    <x-ui.input type="time" name="requested_out" :label="__('Jam pulang')" />
                </div>
                <div>
                    <label for="reason" class="block text-sm font-medium text-gray-900">{{ __('Alasan') }} <span class="text-danger-600" aria-hidden="true">*</span></label>
                    <textarea id="reason" name="reason" rows="3" maxlength="1000" required @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror
                        class="mt-1 block w-full rounded-md border px-3 py-2 text-base shadow-sm focus:outline-2 focus:outline-primary-600 {{ $errors->has('reason') ? 'border-danger-600' : 'border-gray-300' }}">{{ old('reason') }}</textarea>
                    @error('reason')<p id="reason-error" class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <div class="flex gap-2">
                    <x-ui.button x-bind:disabled="busy">{{ __('Ajukan') }}</x-ui.button>
                    <x-ui.button variant="secondary" :href="route('attendance-corrections.index')">{{ __('Batal') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
