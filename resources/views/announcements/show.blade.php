<x-layouts.app :title="$announcement->title">
    <x-ui.page-header :title="$announcement->title"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengumuman') => route('announcements.index'), $announcement->title => null]" />
    <x-ui.card>
        {{-- body_html disanitasi (whitelist) saat disimpan: SaveAnnouncement. --}}
        <div class="space-y-3 text-sm [&_a]:text-primary-600 [&_a]:underline [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5 [&_h3]:text-lg [&_h3]:font-semibold [&_h4]:font-semibold [&_blockquote]:border-l-4 [&_blockquote]:pl-3">{!! $announcement->body_html !!}</div>
    </x-ui.card>
</x-layouts.app>
