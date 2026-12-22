<x-layouts.app :title="__('Rekap Kehadiran')">
    <x-ui.page-header :title="__('Rekap Kehadiran')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Rekap Kehadiran') => null]">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('attendance.summary.export', array_filter(['month' => $month->format('Y-m'), 'org_unit_id' => $unit]))">{{ __('Export Excel (CSV)') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <form method="GET" class="mb-4 grid gap-3 sm:grid-cols-4 sm:items-end">
            <x-ui.input type="month" name="month" :label="__('Bulan')" :value="$month->format('Y-m')" />
            @include('employees.partials.select', ['name' => 'org_unit_id', 'label' => __('Unit'), 'value' => $unit, 'placeholder' => __('Semua unit'),
                'options' => $orgUnits->pluck('name', 'code')->all()])
            <div><x-ui.button variant="secondary">{{ __('Tampilkan') }}</x-ui.button></div>
        </form>

        @if ($employees->isEmpty())
            <x-ui.empty-state :title="__('Tidak ada karyawan dalam cakupan Anda')" />
        @else
            <div class="overflow-x-auto">
                <table data-no-stack class="min-w-full divide-y divide-gray-200 text-sm">
                    <caption class="sr-only">{{ __('Rekap kehadiran :month', ['month' => $month->locale('id')->translatedFormat('F Y')]) }}</caption>
                    <thead class="text-left text-gray-600">
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Karyawan') }}</th>
                            @foreach ($statuses as $s)<th scope="col" class="py-2 pr-3 text-right font-medium">{{ $s->label() }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($employees as $e)
                            <tr>
                                <th scope="row" class="py-2 pr-4 text-left font-normal">
                                    <div class="font-medium text-gray-900">{{ $e->full_name }}</div>
                                    <div class="text-xs text-gray-600">{{ $e->employee_number }}</div>
                                </th>
                                @foreach ($statuses as $s)<td class="py-2 pr-3 text-right tabular-nums">{{ $counts[$e->id][$s->value] ?? 0 }}</td>@endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $employees->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
