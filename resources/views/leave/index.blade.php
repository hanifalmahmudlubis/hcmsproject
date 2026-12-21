<x-layouts.app :title="__('Pengajuan Cuti')">
    <x-ui.page-header :title="__('Pengajuan Cuti')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengajuan Cuti') => null]">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('leave-balances.index')">{{ __('Saldo Cuti') }}</x-ui.button>
            <x-ui.button :href="route('leave-requests.create')">{{ __('Ajukan Cuti') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <x-ui.card>
        @if ($leaves->isEmpty())
            <x-ui.empty-state :title="__('Belum ada pengajuan cuti')" :description="__('Ajukan cuti dan pantau statusnya di sini.')" />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <caption class="sr-only">{{ __('Daftar pengajuan cuti') }}</caption>
                    <thead class="text-left text-gray-600">
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Jenis') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Tanggal') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Hari kerja') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Alasan') }}</th>
                            <th scope="col" class="py-2 font-medium">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($leaves as $l)
                            <tr class="align-top">
                                <td class="py-2 pr-4"><a href="{{ route('leave-requests.show', $l) }}" class="font-medium text-primary-600 hover:underline">{{ $l->leaveType->name }}</a></td>
                                <td class="py-2 pr-4 whitespace-nowrap">{{ $l->start_date->locale('id')->translatedFormat('d M Y') }} – {{ $l->end_date->locale('id')->translatedFormat('d M Y') }}</td>
                                <td class="py-2 pr-4 tabular-nums">{{ $l->days }}</td>
                                <td class="py-2 pr-4">{{ \Illuminate\Support\Str::limit($l->reason, 60) }}</td>
                                <td class="py-2"><x-ui.badge :status="$l->approvalRequest?->status->value ?? $l->status->value" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $leaves->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
