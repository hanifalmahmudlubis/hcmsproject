<x-layouts.app :title="__('Pengumuman')">
    <x-ui.page-header :title="__('Pengumuman')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengumuman') => null]" />

    @if ($announcements->isEmpty())
        <x-ui.card><x-ui.empty-state :title="__('Belum ada pengumuman')" :description="__('Pengumuman perusahaan akan tampil di sini.')" /></x-ui.card>
    @else
        <ul class="grid gap-5 md:grid-cols-2">
            @foreach ($announcements as $a)
                <li>
                    <a href="{{ route('announcements.show', $a) }}" class="flex h-full items-start gap-4 rounded-lg border border-gray-200 bg-white p-5 shadow-sm transition-colors duration-150 hover:border-primary-200 hover:bg-primary-50">
                        <span class="grid size-11 shrink-0 place-items-center rounded-md bg-primary-50 text-primary-600"><x-ui.icon name="megaphone" class="size-6" /></span>
                        <span class="min-w-0">
                            <span class="block font-semibold">{{ $a->title }}</span>
                            <span class="mt-1 flex flex-wrap items-center gap-2 text-sm text-gray-600">
                                {{ $a->publish_at?->setTimezone(config('hcms.display_timezone'))->locale('id')->translatedFormat('d M Y') }}
                                @if ($a->is_pinned)<x-ui.badge color="gray">{{ __('Disematkan') }}</x-ui.badge>@endif
                                @unless ($a->is_read)<x-ui.badge color="info">{{ __('Baru') }}</x-ui.badge>@endunless
                            </span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.app>
