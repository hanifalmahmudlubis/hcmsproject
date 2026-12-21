<x-layouts.app :title="__('Kelola Pengumuman')">
    <x-ui.page-header :title="__('Kelola Pengumuman')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Kelola Pengumuman') => null]">
        <x-slot:actions><x-ui.button :href="route('announcements.create')">{{ __('Buat Pengumuman') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <x-ui.card>
        @if ($announcements->isEmpty())
            <x-ui.empty-state :title="__('Belum ada pengumuman')" :description="__('Buat pengumuman pertama untuk karyawan.')" />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <caption class="sr-only">{{ __('Daftar pengumuman') }}</caption>
                    <thead class="text-left text-gray-600">
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Judul') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Tayang') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Target') }}</th>
                            <th scope="col" class="py-2 font-medium">{{ __('Pembaca') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($announcements as $a)
                            <tr class="align-top">
                                <td class="py-2 pr-4"><a href="{{ route('announcements.edit', $a) }}" class="font-medium text-primary-600 hover:underline">{{ $a->title }}</a>@if ($a->is_pinned) <span class="text-xs text-gray-600">({{ __('disematkan') }})</span>@endif</td>
                                <td class="py-2 pr-4 whitespace-nowrap">{{ $a->publish_at?->setTimezone(config('hcms.display_timezone'))->format('d/m/Y H:i') ?? '—' }} – {{ $a->expire_at?->setTimezone(config('hcms.display_timezone'))->format('d/m/Y H:i') ?? '∞' }}</td>
                                <td class="py-2 pr-4">{{ $a->audience ? implode(', ', [...($a->audience['units'] ?? []), ...array_map(fn ($l) => $l === 0 ? 'BOD' : 'BOD-'.$l, $a->audience['bod_levels'] ?? [])]) : __('Semua karyawan') }}</td>
                                <td class="py-2 tabular-nums">{{ $a->reads_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $announcements->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
