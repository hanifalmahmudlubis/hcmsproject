<x-layouts.app :title="__('Permintaan Tenaga Kerja')">
    <x-ui.page-header :title="__('Permintaan Tenaga Kerja')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Permintaan Tenaga Kerja') => null]">
        <x-slot:actions>@can('create', \App\Domain\Recruitment\Models\JobRequisition::class)<x-ui.button :href="route('job-requisitions.create')">{{ __('Ajukan Permintaan') }}</x-ui.button>@endcan</x-slot:actions>
    </x-ui.page-header>
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <x-ui.card>
        @if ($requisitions->isEmpty())
            <x-ui.empty-state :title="__('Belum ada permintaan tenaga kerja')" />
        @else
            <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">{{ __('Daftar permintaan tenaga kerja') }}</caption>
                <thead class="text-left text-gray-600"><tr>
                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Unit') }}</th><th scope="col" class="py-2 pr-4 font-medium">{{ __('Jabatan') }}</th>
                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Jumlah') }}</th><th scope="col" class="py-2 font-medium">{{ __('Status') }}</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                @foreach ($requisitions as $r)
                    <tr><td class="py-2 pr-4"><a href="{{ route('job-requisitions.show', $r) }}" class="font-medium text-primary-600 hover:underline">{{ $r->orgUnit->name }}</a></td>
                        <td class="py-2 pr-4">{{ $r->position?->name ?? '—' }}</td><td class="py-2 pr-4 tabular-nums">{{ $r->quantity }}</td>
                        <td class="py-2"><x-ui.badge :status="$r->status->value" /></td></tr>
                @endforeach
                </tbody></table></div>
            <div class="mt-4">{{ $requisitions->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
