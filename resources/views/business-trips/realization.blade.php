@php $labels = ['PER_DIEM' => __('Uang harian'), 'TRANSPORT' => __('Transport'), 'ACCOMMODATION' => __('Akomodasi'), 'OTHER' => __('Lain-lain')]; @endphp
<x-layouts.app :title="__('Realisasi Perjalanan Dinas')">
    <x-ui.page-header :title="__('Realisasi Perjalanan Dinas')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Perjalanan Dinas') => route('business-trips.index'), $trip->destination => route('business-trips.show', $trip), __('Realisasi') => null]" />

    <div class="mx-auto max-w-2xl">
        <x-ui.card>
            @if ($errors->has('realization'))<x-ui.alert type="danger" class="mb-4">{{ $errors->first('realization') }}</x-ui.alert>@endif
            <p class="mb-4 text-sm text-gray-600">{{ __('Isi biaya sebenarnya per kategori (rupiah) dan unggah bukti (PDF/JPG/PNG maks 5 MB). Setelah disimpan, realisasi tidak dapat diubah. Uang muka: Rp :a.', ['a' => number_format($trip->advance_amount, 0, ',', '.')]) }}</p>
            <form method="POST" action="{{ route('business-trips.realization.store', $trip) }}" enctype="multipart/form-data" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                @foreach ($trip->costs as $c)
                    @php $cat = $c->category->value; @endphp
                    <fieldset class="grid gap-3 sm:grid-cols-2">
                        <legend class="mb-1 text-sm font-medium text-gray-900">{{ $labels[$cat] }} <span class="font-normal text-gray-600">({{ __('rencana') }} Rp {{ number_format($c->planned_amount, 0, ',', '.') }})</span></legend>
                        <x-ui.input type="number" min="0" :name="'costs['.$cat.'][actual_amount]'" :id="'actual_'.$cat" :label="__('Realisasi')" :value="$c->actual_amount ?? $c->planned_amount" required />
                        <x-ui.input type="file" :name="'costs['.$cat.'][receipt]'" :id="'receipt_'.$cat" :label="__('Bukti')" accept=".pdf,.jpg,.jpeg,.png" />
                    </fieldset>
                    @foreach ($errors->get('costs.'.$cat.'.*') as $messages)<p class="-mt-2 text-sm text-danger-600">{{ $messages[0] }}</p>@endforeach
                @endforeach
                <div class="flex gap-2">
                    <x-ui.button x-bind:disabled="busy">{{ __('Simpan realisasi') }}</x-ui.button>
                    <x-ui.button variant="secondary" :href="route('business-trips.show', $trip)">{{ __('Batal') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
