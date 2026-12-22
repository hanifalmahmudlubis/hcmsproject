@php
    $editing = $trip !== null;
    $cost = fn (string $cat) => $trip?->costs->firstWhere('category.value', $cat)?->planned_amount;
    $chosen = old('participants', $trip?->participants->pluck('public_id')->all() ?? []);
    $title = $editing ? __('Ubah Perjalanan Dinas') : __('Ajukan Perjalanan Dinas');
@endphp
<x-layouts.app :title="$title">
    <x-ui.page-header :title="$title"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Perjalanan Dinas') => route('business-trips.index'), $title => null]" />

    <div class="mx-auto max-w-2xl">
        <x-ui.card>
            <form method="POST" action="{{ $editing ? route('business-trips.update', $trip) : route('business-trips.store') }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                @if ($editing) @method('PATCH') @endif
                <x-ui.input name="destination" :label="__('Tujuan (kota/negara)')" :value="$trip?->destination" maxlength="255" required />
                <div>
                    <input type="hidden" name="is_overseas" value="0">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-900">
                        <input type="checkbox" name="is_overseas" value="1" @checked(old('is_overseas', $trip?->is_overseas)) class="rounded border-gray-300"> {{ __('Luar negeri') }}
                    </label>
                </div>
                <div>
                    <label for="purpose" class="block text-sm font-medium text-gray-900">{{ __('Maksud perjalanan') }} <span class="text-danger-600" aria-hidden="true">*</span></label>
                    <textarea id="purpose" name="purpose" rows="3" maxlength="2000" required @error('purpose') aria-invalid="true" aria-describedby="purpose-error" @enderror
                        class="mt-1 block w-full rounded-md border px-3 py-2 text-base focus:outline-2 focus:outline-primary-600 {{ $errors->has('purpose') ? 'border-danger-600' : 'border-gray-300' }}">{{ old('purpose', $trip?->purpose) }}</textarea>
                    @error('purpose')<p id="purpose-error" class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.input type="date" name="depart_date" :label="__('Tanggal berangkat')" :value="$trip?->depart_date->toDateString()" required />
                    <x-ui.input type="date" name="return_date" :label="__('Tanggal pulang')" :value="$trip?->return_date->toDateString()" required />
                </div>
                <div>
                    <label for="participants" class="block text-sm font-medium text-gray-900">{{ __('Peserta lain (opsional, maks :n)', ['n' => \App\Domain\BusinessTrip\Actions\SaveBusinessTrip::MAX_PARTICIPANTS - 1]) }}</label>
                    <select id="participants" name="participants[]" multiple size="6" class="mt-1 block w-full rounded-md border border-gray-300 bg-white min-h-11 px-3 py-2 text-base sm:min-h-10 focus:outline-2 focus:outline-primary-600 sm:text-sm">
                        @foreach ($colleagues as $id => $name)<option value="{{ $id }}" @selected(in_array($id, $chosen, true))>{{ $name }}</option>@endforeach
                    </select>
                    @error('participants')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <p class="text-sm text-gray-600">{{ __('Uang harian dihitung otomatis dari tarif zona & level jabatan setiap peserta × jumlah hari. Isi biaya lain dalam rupiah.') }}</p>
                <div class="grid gap-3 sm:grid-cols-3">
                    <x-ui.input type="number" min="0" name="costs[TRANSPORT]" id="costs_TRANSPORT" :label="__('Transport')" :value="$cost('TRANSPORT')" />
                    <x-ui.input type="number" min="0" name="costs[ACCOMMODATION]" id="costs_ACCOMMODATION" :label="__('Akomodasi')" :value="$cost('ACCOMMODATION')" />
                    <x-ui.input type="number" min="0" name="costs[OTHER]" id="costs_OTHER" :label="__('Lain-lain')" :value="$cost('OTHER')" />
                </div>
                <x-ui.input type="number" min="0" name="advance_amount" :label="__('Uang muka')" :value="$trip?->advance_amount ?? 0" :hint="__('Tidak boleh melebihi total anggaran.')" />
                <div class="flex gap-2">
                    <x-ui.button x-bind:disabled="busy">{{ __('Simpan draf') }}</x-ui.button>
                    <x-ui.button variant="secondary" :href="route('business-trips.index')">{{ __('Batal') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
