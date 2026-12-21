<x-layouts.app :title="__('Perjalanan Dinas')">
    <x-ui.page-header :title="__('Perjalanan Dinas')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Perjalanan Dinas') => null]">
        <x-slot:actions>
            @can('business_trip.view')<x-ui.button variant="secondary" :href="route('business-trips.report')">{{ __('Laporan') }}</x-ui.button>@endcan
            <x-ui.button :href="route('business-trips.create')">{{ __('Ajukan Dinas') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <x-ui.card>
        @if ($trips->isEmpty())
            <x-ui.empty-state :title="__('Belum ada perjalanan dinas')" :description="__('Ajukan perjalanan dinas sebelum berangkat.')" />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <caption class="sr-only">{{ __('Daftar perjalanan dinas') }}</caption>
                    <thead class="text-left text-gray-600">
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Tujuan') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Tanggal') }}</th>
                            <th scope="col" class="py-2 pr-4 text-right font-medium">{{ __('Anggaran') }}</th>
                            <th scope="col" class="py-2 font-medium">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($trips as $t)
                            <tr class="align-top">
                                <td class="py-2 pr-4"><a href="{{ route('business-trips.show', $t) }}" class="font-medium text-primary-600 hover:underline">{{ $t->destination }}</a></td>
                                <td class="py-2 pr-4 whitespace-nowrap tabular-nums">{{ $t->depart_date->locale('id')->translatedFormat('d M Y') }} – {{ $t->return_date->locale('id')->translatedFormat('d M Y') }}</td>
                                <td class="py-2 pr-4 text-right tabular-nums whitespace-nowrap">Rp {{ number_format($t->total_budget, 0, ',', '.') }}</td>
                                <td class="py-2">@include('business-trips.partials.status', ['status' => $t->status->value])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $trips->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
