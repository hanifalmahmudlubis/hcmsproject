<x-layouts.app :title="__('Koreksi Absen')">
    <x-ui.page-header :title="__('Koreksi Absen')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Koreksi Absen') => null]">
        <x-slot:actions><x-ui.button :href="route('attendance-corrections.create')">{{ __('Ajukan Koreksi') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <x-ui.card>
        @if ($corrections->isEmpty())
            <x-ui.empty-state :title="__('Belum ada pengajuan koreksi')" :description="__('Ajukan koreksi bila lupa check-in atau check-out.')" />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <caption class="sr-only">{{ __('Daftar koreksi absen') }}</caption>
                    <thead class="text-left text-gray-600">
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Tanggal') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Masuk') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Pulang') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Alasan') }}</th>
                            <th scope="col" class="py-2 font-medium">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($corrections as $c)
                            <tr class="align-top">
                                <td class="py-2 pr-4 whitespace-nowrap">{{ $c->date->locale('id')->translatedFormat('d M Y') }}</td>
                                <td class="py-2 pr-4 tabular-nums">{{ $c->requested_in?->setTimezone($tz)->format('H:i') ?? '—' }}</td>
                                <td class="py-2 pr-4 tabular-nums">{{ $c->requested_out?->setTimezone($tz)->format('H:i') ?? '—' }}</td>
                                <td class="py-2 pr-4">{{ $c->reason }}</td>
                                {{-- Status approval (mis. RETURNED) lebih rinci dari kolom status koreksi. --}}
                                <td class="py-2"><x-ui.badge :status="$c->approvalRequest?->status->value ?? $c->status->value" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $corrections->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
