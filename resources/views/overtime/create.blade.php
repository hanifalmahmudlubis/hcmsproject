<x-layouts.app :title="__('Ajukan Lembur')">
    <x-ui.page-header :title="__('Ajukan Lembur')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengajuan Lembur') => route('overtime-requests.index'), __('Ajukan') => null]" />

    <div class="mx-auto max-w-md">
        <x-ui.card>
            <p class="mb-4 text-sm text-gray-600">{{ __('Batas lembur :d jam per hari dan :w jam per minggu. Jam selesai lebih awal dari jam mulai berarti lembur melewati tengah malam.', ['d' => config('hcms.overtime.max_daily_minutes') / 60, 'w' => config('hcms.overtime.max_weekly_minutes') / 60]) }}</p>
            <form method="POST" action="{{ route('overtime-requests.store') }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                <x-ui.input type="date" name="date" :label="__('Tanggal')" :value="$today" required />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input type="time" name="start_time" :label="__('Jam mulai')" required />
                    <x-ui.input type="time" name="end_time" :label="__('Jam selesai')" required />
                </div>
                <div>
                    <label for="reason" class="block text-sm font-medium text-gray-900">{{ __('Alasan') }} <span class="text-danger-600" aria-hidden="true">*</span></label>
                    <textarea id="reason" name="reason" rows="3" maxlength="500" required @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror
                        class="mt-1 block w-full rounded-md border px-3 py-2 text-base shadow-sm focus:outline-2 focus:outline-primary-600 {{ $errors->has('reason') ? 'border-danger-600' : 'border-gray-300' }}">{{ old('reason') }}</textarea>
                    @error('reason')<p id="reason-error" class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <div class="flex gap-2">
                    <x-ui.button x-bind:disabled="busy">{{ __('Ajukan') }}</x-ui.button>
                    <x-ui.button variant="secondary" :href="route('overtime-requests.index')">{{ __('Batal') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
