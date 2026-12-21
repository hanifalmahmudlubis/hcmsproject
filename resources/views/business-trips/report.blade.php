<x-layouts.app :title="__('Laporan Perjalanan Dinas')">
    <x-ui.page-header :title="__('Laporan Perjalanan Dinas')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Perjalanan Dinas') => route('business-trips.index'), __('Laporan') => null]">
        <x-slot:actions><x-ui.button variant="secondary" :href="route('business-trips.report.export', request()->query())">{{ __('Ekspor CSV') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <form method="GET" class="mb-4 grid gap-3 sm:grid-cols-4 sm:items-end">
            <x-ui.input type="date" name="from" :label="__('Dari')" :value="$from" />
            <x-ui.input type="date" name="to" :label="__('Sampai')" :value="$to" />
            @include('employees.partials.select', ['name' => 'org_unit_id', 'label' => __('Unit'), 'options' => $units, 'value' => $unit, 'placeholder' => __('Semua unit')])
            <div><x-ui.button>{{ __('Tampilkan') }}</x-ui.button></div>
        </form>

        @if ($trips->isEmpty())
            <x-ui.empty-state :title="__('Tidak ada perjalanan dinas')" :description="__('Ubah periode atau unit.')" />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <caption class="sr-only">{{ __('Laporan perjalanan dinas') }}</caption>
                    <thead class="text-left text-gray-600"><tr>
                        @foreach ([__('Pemohon'), __('Unit'), __('Tujuan'), __('Berangkat'), __('Pulang'), __('Anggaran'), __('Realisasi'), __('Status')] as $h)<th scope="col" class="py-2 pr-4 font-medium">{{ $h }}</th>@endforeach
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($trips as $t)
                            <tr class="align-top">
                                <td class="py-2 pr-4"><a href="{{ route('business-trips.show', $t) }}" class="font-medium text-primary-600 hover:underline">{{ $t->employee->full_name }}</a></td>
                                <td class="py-2 pr-4">{{ \App\Http\Controllers\Web\BusinessTripReportController::unitName($t) }}</td>
                                <td class="py-2 pr-4">{{ $t->destination }}</td>
                                <td class="py-2 pr-4 whitespace-nowrap tabular-nums">{{ $t->depart_date->toDateString() }}</td>
                                <td class="py-2 pr-4 whitespace-nowrap tabular-nums">{{ $t->return_date->toDateString() }}</td>
                                <td class="py-2 pr-4 text-right tabular-nums">{{ number_format($t->total_budget, 0, ',', '.') }}</td>
                                <td class="py-2 pr-4 text-right tabular-nums">{{ $t->realized_amount === null ? '—' : number_format($t->realized_amount, 0, ',', '.') }}</td>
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
