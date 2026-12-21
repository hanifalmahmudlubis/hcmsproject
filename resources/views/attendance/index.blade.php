<x-layouts.app :title="__('Riwayat Kehadiran')">
    <x-ui.page-header :title="__('Riwayat Kehadiran')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Riwayat Kehadiran') => null]">
        <x-slot:actions><x-ui.button variant="secondary" :href="route('attendance-corrections.create')">{{ __('Ajukan koreksi') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
            <x-ui.input type="month" name="month" :label="__('Bulan')" :value="$month->format('Y-m')" />
            <x-ui.button variant="secondary">{{ __('Tampilkan') }}</x-ui.button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">{{ __('Kehadiran :month', ['month' => $month->locale('id')->translatedFormat('F Y')]) }}</caption>
                <thead class="text-left text-gray-600">
                    <tr>
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('Tanggal') }}</th>
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('Masuk') }}</th>
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('Pulang') }}</th>
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('Status') }}</th>
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('Lokasi') }}</th>
                        <th scope="col" class="py-2"><span class="sr-only">{{ __('Aksi') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($days as $day)
                        @php $a = $attendances->get($day->toDateString()); @endphp
                        <tr>
                            <td class="py-2 pr-4 whitespace-nowrap">{{ $day->locale('id')->translatedFormat('D, d M') }}</td>
                            <td class="py-2 pr-4 tabular-nums">
                                {{ $a?->check_in_at?->setTimezone($tz)->format('H:i') ?? '—' }}
                                @if ($a?->check_in_photo_path)<a href="{{ route('attendance.photo', [$a->public_id, 'in']) }}" class="ml-1 text-primary-600 underline" target="_blank" rel="noopener">{{ __('foto') }}</a>@endif
                            </td>
                            <td class="py-2 pr-4 tabular-nums">
                                {{ $a?->check_out_at?->setTimezone($tz)->format('H:i') ?? '—' }}
                                @if ($a?->check_out_photo_path)<a href="{{ route('attendance.photo', [$a->public_id, 'out']) }}" class="ml-1 text-primary-600 underline" target="_blank" rel="noopener">{{ __('foto') }}</a>@endif
                            </td>
                            <td class="py-2 pr-4">@if ($a?->status)<x-ui.badge :status="$a->status->value" />@else<span class="text-gray-500">—</span>@endif</td>
                            <td class="py-2 pr-4">{{ $a?->location_status?->label() ?? '' }}</td>
                            <td class="py-2">
                                @if ($day->toDateString() <= now($tz)->toDateString())
                                    <a href="{{ route('attendance-corrections.create', ['date' => $day->toDateString()]) }}" class="text-primary-600 hover:underline">{{ __('Koreksi') }}<span class="sr-only"> {{ $day->toDateString() }}</span></a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>
</x-layouts.app>
