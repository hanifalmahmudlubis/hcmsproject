<x-layouts.app :title="__('Pengajuan Izin')">
    <x-ui.page-header :title="__('Pengajuan Izin')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengajuan Izin') => null]">
        <x-slot:actions><x-ui.button :href="route('permission-requests.create')">{{ __('Ajukan Izin') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <x-ui.card>
        @if ($permissions->isEmpty())
            <x-ui.empty-state :title="__('Belum ada pengajuan izin')" :description="__('Ajukan izin keluar kantor, keperluan pribadi, atau dinas.')" />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <caption class="sr-only">{{ __('Daftar pengajuan izin') }}</caption>
                    <thead class="text-left text-gray-600">
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Tanggal') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Jam') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Jenis') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Alasan') }}</th>
                            <th scope="col" class="py-2 font-medium">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($permissions as $p)
                            <tr class="align-top">
                                <td class="py-2 pr-4 whitespace-nowrap"><a href="{{ route('permission-requests.show', $p) }}" class="font-medium text-primary-600 hover:underline">{{ $p->date->locale('id')->translatedFormat('d M Y') }}</a></td>
                                <td class="py-2 pr-4 tabular-nums whitespace-nowrap">{{ substr($p->start_time, 0, 5) }}–{{ substr($p->end_time, 0, 5) }}</td>
                                <td class="py-2 pr-4">{{ $p->type->label() }}</td>
                                <td class="py-2 pr-4">{{ \Illuminate\Support\Str::limit($p->reason, 60) }}</td>
                                <td class="py-2"><x-ui.badge :status="$p->approvalRequest?->status->value ?? $p->status->value" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $permissions->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
