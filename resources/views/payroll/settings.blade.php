<x-layouts.app :title="__('Tarif & Pengaturan Payroll')">
    <x-ui.page-header :title="__('Tarif & Pengaturan Payroll')" :description="__('Setiap perubahan disimpan sebagai versi baru dengan tanggal berlaku; versi lama tetap untuk periode sebelumnya.')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Komponen Payroll') => route('payroll.components.index'), __('Tarif & Pengaturan') => null]" />
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="grid content-start gap-6 lg:col-span-2">
            @forelse ($settings as $key => $versions)
                <x-ui.card :title="$key">
                    <div class="grid gap-4">
                        @foreach ($versions as $v)
                            <details @if ($loop->first) open @endif>
                                <summary class="cursor-pointer text-sm font-medium text-gray-900">
                                    {{ __('Berlaku :date', ['date' => $v->effective_from->format('d/m/Y')]) }}@if ($loop->first) <x-ui.badge color="info">{{ __('Terbaru') }}</x-ui.badge>@endif
                                </summary>
                                <pre class="mt-2 overflow-x-auto rounded-md bg-gray-50 p-3 text-xs text-gray-800">{{ json_encode($v->value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                            </details>
                        @endforeach
                    </div>
                </x-ui.card>
            @empty
                <x-ui.card><x-ui.empty-state :title="__('Belum ada pengaturan')" /></x-ui.card>
            @endforelse
        </div>

        <x-ui.card :title="__('Tambah versi baru')" class="content-start">
            <form method="POST" action="{{ route('payroll.settings.store') }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                @include('employees.partials.select', ['name' => 'key', 'label' => __('Kunci'), 'required' => true, 'options' => array_combine($keys, $keys)])
                <x-ui.input type="date" name="effective_from" :label="__('Berlaku mulai')" required />
                <div>
                    <label for="value" class="block text-sm font-medium text-gray-900">{{ __('Nilai (JSON objek)') }} <span class="text-danger-600" aria-hidden="true">*</span></label>
                    <textarea id="value" name="value" rows="12" required spellcheck="false" @error('value') aria-invalid="true" aria-describedby="value-error" @enderror
                        class="mt-1 block w-full rounded-md border px-3 py-2 font-mono text-xs shadow-sm focus:outline-2 focus:outline-primary-600 {{ $errors->has('value') ? 'border-danger-600' : 'border-gray-300' }}">{{ is_array(old('value')) ? json_encode(old('value'), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : old('value') }}</textarea>
                    @error('value')<p id="value-error" class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                    <p class="mt-1 text-sm text-gray-600">{{ __('Salin versi terbaru lalu ubah angkanya. Uang dalam rupiah bulat.') }}</p>
                </div>
                <x-ui.button x-bind:disabled="busy">{{ __('Simpan versi') }}</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
