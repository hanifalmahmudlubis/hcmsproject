<x-layouts.app :title="__('Pengumuman')">
    <x-ui.page-header :title="__('Pengumuman')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengumuman') => null]" />

    @if ($announcements->isEmpty())
        <x-ui.card><x-ui.empty-state :title="__('Belum ada pengumuman')" :description="__('Pengumuman perusahaan akan tampil di sini.')" /></x-ui.card>
    @else
        <ul class="grid gap-3">
            @foreach ($announcements as $a)
                <li>
                    <x-ui.card>
                        <a href="{{ route('announcements.show', $a) }}" class="font-medium text-primary-600 hover:underline">{{ $a->title }}</a>
                        @if ($a->is_pinned)<span class="ml-2 text-xs text-gray-600">{{ __('Disematkan') }}</span>@endif
                        @unless ($a->is_read)<span class="ml-2 text-xs font-medium text-primary-600">{{ __('Baru') }}</span>@endunless
                        <p class="mt-1 text-sm text-gray-600">{{ $a->publish_at?->setTimezone(config('hcms.display_timezone'))->locale('id')->translatedFormat('d M Y') }}</p>
                    </x-ui.card>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.app>
