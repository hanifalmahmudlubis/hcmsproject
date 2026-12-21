@props(['title', 'feature', 'description' => null, 'breadcrumbs' => []])
{{-- Halaman kerangka Tahap 1: TIDAK menampilkan data palsu. Lihat docs/17. --}}
@php $meta = config("hcms.features.$feature", ['status' => 'skeleton', 'stage' => null, 'label' => $feature]); @endphp
<x-layouts.app :title="$title">
    <x-ui.page-header :title="$title" :description="$description" :breadcrumbs="$breadcrumbs">
        <x-slot:actions><x-ui.badge :status="$meta['status']" /></x-slot:actions>
    </x-ui.page-header>
    <x-ui.card>
        <x-ui.empty-state icon="wrench" :title="__('Fitur ini sedang dalam pengembangan')"
            :description="__('Modul :label dijadwalkan selesai pada Tahap :stage. Halaman ini sudah disiapkan agar alur dan menu dapat ditinjau.', ['label' => $meta['label'], 'stage' => $meta['stage'] ?? '-'])" />
        {{ $slot }}
    </x-ui.card>
</x-layouts.app>
