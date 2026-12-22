<x-layouts.app :title="__('Ajukan Permintaan Tenaga Kerja')">
    <x-ui.page-header :title="__('Ajukan Permintaan Tenaga Kerja')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Permintaan Tenaga Kerja') => route('job-requisitions.index'), __('Ajukan') => null]" />
    <div class="mx-auto max-w-md"><x-ui.card>
        <form method="POST" action="{{ route('job-requisitions.store') }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
            @csrf
            <div>
                <label for="org_unit" class="block text-sm font-medium text-gray-900">{{ __('Unit') }} <span class="text-danger-600" aria-hidden="true">*</span></label>
                <select id="org_unit" name="org_unit" required class="mt-1 block w-full rounded-md border border-gray-300 min-h-11 px-3 py-2 text-base sm:min-h-10 focus:outline-2 focus:outline-primary-600 sm:text-sm">
                    @foreach ($units as $u)<option value="{{ $u->code }}" @selected(old('org_unit') === $u->code)>{{ $u->name }}</option>@endforeach
                </select>
                @error('org_unit')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
            </div>
            <x-ui.input name="position" :label="__('Kode jabatan (opsional)')" />
            <x-ui.input type="number" name="quantity" :label="__('Jumlah kebutuhan')" min="1" required />
            <div>
                <label for="reason" class="block text-sm font-medium text-gray-900">{{ __('Alasan') }}</label>
                <textarea id="reason" name="reason" rows="3" maxlength="1000" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-base focus:outline-2 focus:outline-primary-600 sm:text-sm">{{ old('reason') }}</textarea>
                @error('reason')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
            </div>
            <div class="flex gap-2"><x-ui.button x-bind:disabled="busy">{{ __('Ajukan') }}</x-ui.button><x-ui.button variant="secondary" :href="route('job-requisitions.index')">{{ __('Batal') }}</x-ui.button></div>
        </form>
    </x-ui.card></div>
</x-layouts.app>
