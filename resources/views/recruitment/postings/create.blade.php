<x-layouts.app :title="__('Buat Lowongan')">
    <x-ui.page-header :title="__('Buat Lowongan')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Lowongan') => route('job-postings.index'), __('Buat') => null]" />
    <div class="mx-auto max-w-lg"><x-ui.card>
        <form method="POST" action="{{ route('job-postings.store') }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
            @csrf
            <div>
                <label for="requisition_id" class="block text-sm font-medium text-gray-900">{{ __('Permintaan tenaga kerja (disetujui)') }} <span class="text-danger-600" aria-hidden="true">*</span></label>
                <select id="requisition_id" name="requisition_id" required class="mt-1 block w-full rounded-md border border-gray-300 min-h-11 px-3 py-2 text-base sm:min-h-10 focus:outline-2 focus:outline-primary-600 sm:text-sm">
                    @foreach ($requisitions as $r)<option value="{{ $r->public_id }}">{{ $r->orgUnit->name }} — {{ $r->position?->name ?? __('Tanpa jabatan') }} ({{ $r->quantity }})</option>@endforeach
                </select>
                @error('requisition_id')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
            </div>
            <x-ui.input name="title" :label="__('Judul')" required />
            <div>
                <label for="description" class="block text-sm font-medium text-gray-900">{{ __('Deskripsi') }} <span class="text-danger-600" aria-hidden="true">*</span></label>
                <textarea id="description" name="description" rows="6" required class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-base focus:outline-2 focus:outline-primary-600 sm:text-sm">{{ old('description') }}</textarea>
                @error('description')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <x-ui.input type="date" name="open_date" :label="__('Tanggal buka')" :value="$today" required />
                <x-ui.input type="date" name="close_date" :label="__('Tanggal tutup')" />
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-900"><input type="checkbox" name="is_public" value="1" @checked(old('is_public')) class="size-4 rounded border-gray-300"> {{ __('Tampilkan di halaman karir publik') }}</label>
            <div class="flex gap-2"><x-ui.button x-bind:disabled="busy">{{ __('Simpan') }}</x-ui.button><x-ui.button variant="secondary" :href="route('job-postings.index')">{{ __('Batal') }}</x-ui.button></div>
        </form>
    </x-ui.card></div>
</x-layouts.app>
