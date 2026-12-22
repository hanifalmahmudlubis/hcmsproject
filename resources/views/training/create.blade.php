<x-layouts.app :title="__('Tambah Pelatihan')">
    <x-ui.page-header :title="__('Tambah Pelatihan')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Kelola Pelatihan') => route('trainings.manage'), __('Tambah') => null]" />
    <div class="mx-auto max-w-md"><x-ui.card>
        <form method="POST" action="{{ route('trainings.store') }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
            @csrf
            <x-ui.input name="title" :label="__('Judul')" required />
            <x-ui.input name="provider" :label="__('Penyelenggara')" />
            <div>
                <label for="type" class="block text-sm font-medium text-gray-900">{{ __('Jenis') }}</label>
                <select id="type" name="type" class="mt-1 block w-full rounded-md border border-gray-300 min-h-11 px-3 py-2 text-base sm:min-h-10 sm:text-sm">
                    <option value="INTERNAL">{{ __('Internal') }}</option><option value="EXTERNAL" @selected(old('type') === 'EXTERNAL')>{{ __('Eksternal') }}</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <x-ui.input type="date" name="start_date" :label="__('Mulai')" required />
                <x-ui.input type="date" name="end_date" :label="__('Selesai')" required />
            </div>
            <div class="grid grid-cols-2 gap-3">
                <x-ui.input type="number" name="quota" :label="__('Kuota (kosong = tanpa batas)')" min="1" />
                <x-ui.input type="number" name="cost" :label="__('Biaya (Rp)')" value="0" min="0" />
            </div>
            <div class="flex gap-2"><x-ui.button x-bind:disabled="busy">{{ __('Simpan') }}</x-ui.button><x-ui.button variant="secondary" :href="route('trainings.manage')">{{ __('Batal') }}</x-ui.button></div>
        </form>
    </x-ui.card></div>
</x-layouts.app>
