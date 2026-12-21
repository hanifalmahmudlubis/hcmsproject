<x-layouts.app :title="__('Pengajuan Lembur')">
    <x-ui.page-header :title="__('Pengajuan Lembur')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengajuan Lembur') => null]">
        <x-slot:actions><x-ui.button :href="route('overtime-requests.create')">{{ __('Ajukan Lembur') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <x-ui.card>
        @if ($overtimes->isEmpty())
            <x-ui.empty-state :title="__('Belum ada pengajuan lembur')" :description="__('Ajukan rencana lembur sebelum dilaksanakan.')" />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <caption class="sr-only">{{ __('Daftar pengajuan lembur') }}</caption>
                    <thead class="text-left text-gray-600">
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Tanggal') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Rencana') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Aktual') }}</th>
                            <th scope="col" class="py-2 font-medium">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($overtimes as $o)
                            @php($tz = \App\Domain\Attendance\Models\Attendance::timezoneFor($o->employee))
                            <tr class="align-top">
                                <td class="py-2 pr-4 whitespace-nowrap"><a href="{{ route('overtime-requests.show', $o) }}" class="font-medium text-primary-600 hover:underline">{{ $o->date->locale('id')->translatedFormat('d M Y') }}</a></td>
                                <td class="py-2 pr-4 tabular-nums whitespace-nowrap">{{ $o->planned_start->setTimezone($tz)->format('H:i') }}–{{ $o->planned_end->setTimezone($tz)->format('H:i') }}</td>
                                <td class="py-2 pr-4 tabular-nums whitespace-nowrap">{{ $o->actual_minutes === null ? '—' : intdiv($o->actual_minutes, 60).' '.__('jam').' '.($o->actual_minutes % 60).' '.__('mnt') }}</td>
                                <td class="py-2"><x-ui.badge :status="$o->approvalRequest?->status->value ?? $o->status->value" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $overtimes->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
