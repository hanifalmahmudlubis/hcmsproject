@php $types = collect(\App\Domain\Permission\Enums\PermissionType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all(); @endphp
<x-layouts.app :title="__('Ajukan Izin')">
    <x-ui.page-header :title="__('Ajukan Izin')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengajuan Izin') => route('permission-requests.index'), __('Ajukan') => null]" />

    <div class="mx-auto max-w-md">
        <x-ui.card>
            <form method="POST" action="{{ route('permission-requests.store') }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                @include('employees.partials.select', ['name' => 'type', 'label' => __('Jenis izin'), 'required' => true, 'options' => $types, 'placeholder' => __('Pilih jenis izin')])
                <x-ui.input type="date" name="date" :label="__('Tanggal')" :value="$today" required />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input type="time" name="start_time" :label="__('Jam mulai')" required />
                    <x-ui.input type="time" name="end_time" :label="__('Jam selesai')" required />
                </div>
                <x-ui.input name="destination" :label="__('Tujuan')" maxlength="255" />
                <div>
                    <label for="reason" class="block text-sm font-medium text-gray-900">{{ __('Alasan') }} <span class="text-danger-600" aria-hidden="true">*</span></label>
                    <textarea id="reason" name="reason" rows="3" maxlength="500" required @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror
                        class="mt-1 block w-full rounded-md border px-3 py-2 text-base shadow-sm focus:outline-2 focus:outline-primary-600 {{ $errors->has('reason') ? 'border-danger-600' : 'border-gray-300' }}">{{ old('reason') }}</textarea>
                    @error('reason')<p id="reason-error" class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <div class="flex gap-2">
                    <x-ui.button x-bind:disabled="busy">{{ __('Ajukan') }}</x-ui.button>
                    <x-ui.button variant="secondary" :href="route('permission-requests.index')">{{ __('Batal') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
