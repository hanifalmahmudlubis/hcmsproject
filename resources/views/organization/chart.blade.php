<x-layouts.app :title="__('Bagan Organisasi')">
    <x-ui.page-header :title="__('Bagan Organisasi')" :description="$unit ? __('Jabatan di :unit beserta bawahannya.', ['unit' => $unit->name]) : null"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Bagan Organisasi') => null]" />

    <x-ui.card>
        <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
            <div class="min-w-64">
                @include('organization.partials.select', ['name' => 'unit', 'label' => __('Unit'), 'selected' => $unit?->code,
                    'options' => $units->mapWithKeys(fn ($u) => [$u->code => "{$u->code} — {$u->name}"])])
            </div>
            <x-ui.button variant="secondary">{{ __('Tampilkan') }}</x-ui.button>
        </form>

        @if ($roots->isEmpty())
            <x-ui.empty-state :title="__('Belum ada jabatan di unit ini')" />
        @else
            <div class="overflow-x-auto">
                <ul aria-label="{{ __('Bagan jabatan') }}">
                    @foreach ($roots as $node)
                        @include('organization.chart-node', ['node' => $node, 'depth' => 0])
                    @endforeach
                </ul>
            </div>
        @endif
    </x-ui.card>
</x-layouts.app>
