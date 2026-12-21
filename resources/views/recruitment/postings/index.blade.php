<x-layouts.app :title="__('Lowongan')">
    <x-ui.page-header :title="__('Lowongan')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Lowongan') => null]">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('applications.index')">{{ __('Lamaran') }}</x-ui.button>
            <x-ui.button :href="route('job-postings.create')">{{ __('Buat Lowongan') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <x-ui.card>
        @if ($postings->isEmpty())
            <x-ui.empty-state :title="__('Belum ada lowongan')" :description="__('Lowongan dibuat dari permintaan tenaga kerja yang sudah disetujui.')" />
        @else
            <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">{{ __('Daftar lowongan') }}</caption>
                <thead class="text-left text-gray-600"><tr>
                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Judul') }}</th><th scope="col" class="py-2 pr-4 font-medium">{{ __('Publik') }}</th>
                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Buka') }}</th><th scope="col" class="py-2 pr-4 font-medium">{{ __('Tutup') }}</th><th scope="col" class="py-2 font-medium">{{ __('Pelamar') }}</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                @foreach ($postings as $p)
                    <tr><td class="py-2 pr-4"><a href="{{ route('job-postings.show', $p) }}" class="font-medium text-primary-600 hover:underline">{{ $p->title }}</a></td>
                        <td class="py-2 pr-4">{{ $p->is_public ? __('Ya') : __('Internal') }}</td>
                        <td class="py-2 pr-4 whitespace-nowrap">{{ $p->open_date->toDateString() }}</td><td class="py-2 pr-4 whitespace-nowrap">{{ $p->close_date?->toDateString() ?? '—' }}</td>
                        <td class="py-2 tabular-nums">{{ $p->applications_count }}</td></tr>
                @endforeach
                </tbody></table></div>
            <div class="mt-4">{{ $postings->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
