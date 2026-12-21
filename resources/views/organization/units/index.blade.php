<x-layouts.app :title="__('Struktur Unit Organisasi')">
    <x-ui.page-header :title="__('Struktur Unit Organisasi')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Struktur Unit Organisasi') => null]">
        <x-slot:actions><x-ui.button variant="secondary" :href="route('org-chart.index')">{{ __('Lihat bagan') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6">
        <x-ui.card :title="__('Pohon unit')">
            @if ($tree->isEmpty())
                <x-ui.empty-state :title="__('Belum ada unit organisasi')" :description="__('Tambahkan unit akar (mis. Direktorat Utama) lebih dulu.')" />
            @else
                <ul aria-label="{{ __('Pohon unit organisasi') }}">
                    @foreach ($tree as $node)
                        @include('organization.units.node', ['node' => $node, 'depth' => 0])
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        @can('org.manage')
            <x-ui.card :title="__('Tambah unit')">
                @include('organization.units.form', ['unit' => null])
            </x-ui.card>
        @endcan
    </div>
</x-layouts.app>
