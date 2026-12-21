@php $typeOptions = $types->mapWithKeys(fn ($t) => [$t->public_id => $t->name])->all(); @endphp
<x-layouts.app :title="__('Ajukan Cuti')">
    <x-ui.page-header :title="__('Ajukan Cuti')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengajuan Cuti') => route('leave-requests.index'), __('Ajukan') => null]" />

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <form method="POST" action="{{ route('leave-requests.store') }}" enctype="multipart/form-data" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                @include('employees.partials.select', ['name' => 'leave_type_id', 'label' => __('Jenis cuti'), 'required' => true, 'options' => $typeOptions, 'placeholder' => __('Pilih jenis cuti')])
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.input type="date" name="start_date" :label="__('Tanggal mulai')" required />
                    <x-ui.input type="date" name="end_date" :label="__('Tanggal selesai')" required />
                </div>
                <p class="-mt-2 text-sm text-gray-600">{{ __('Jumlah hari dihitung dari hari kerja (akhir pekan & hari libur tidak dihitung).') }}</p>
                <div>
                    <label for="reason" class="block text-sm font-medium text-gray-900">{{ __('Alasan') }} <span class="text-danger-600" aria-hidden="true">*</span></label>
                    <textarea id="reason" name="reason" rows="3" maxlength="1000" required @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror
                        class="mt-1 block w-full rounded-md border px-3 py-2 text-base shadow-sm focus:outline-2 focus:outline-primary-600 {{ $errors->has('reason') ? 'border-danger-600' : 'border-gray-300' }}">{{ old('reason') }}</textarea>
                    @error('reason')<p id="reason-error" class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <x-ui.input type="file" name="attachment" :label="__('Lampiran')" accept=".pdf,.jpg,.jpeg,.png" :hint="__('PDF/JPG/PNG maks 5 MB. Wajib untuk cuti sakit lebih dari batas hari jenis cuti.')" />
                <div class="flex gap-2">
                    <x-ui.button x-bind:disabled="busy">{{ __('Ajukan') }}</x-ui.button>
                    <x-ui.button variant="secondary" :href="route('leave-requests.index')">{{ __('Batal') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card :title="__('Saldo tersedia')">
            @include('leave.partials.balances-table', ['balances' => $balances, 'compact' => true])
        </x-ui.card>
    </div>
</x-layouts.app>
