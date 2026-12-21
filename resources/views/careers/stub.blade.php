{{-- Halaman karir publik (Tahap 1): kerangka tanpa data. Implementasi di Tahap 12. --}}
<x-layouts.guest :title="__('Karir')">
    <x-ui.card>
        <x-ui.empty-state icon="wrench" :title="__('Halaman karir sedang dalam pengembangan')"
            :description="__('Lowongan akan tampil di sini setelah modul Rekrutmen selesai (Tahap :stage).', ['stage' => config('hcms.features.recruitment.stage')])" />
    </x-ui.card>
</x-layouts.guest>
