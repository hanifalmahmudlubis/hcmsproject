<x-layouts.app :title="__('Beranda')">
    <x-ui.page-header :title="__('Halo, :name', ['name' => auth()->user()->name])"
        :description="__('Ringkasan dan status pengembangan modul HCMS.')" />

    <x-ui.card :title="__('Status modul')">
        <ul class="divide-y divide-gray-200">
            @foreach ($features as $key => $feature)
                <li class="flex items-center justify-between gap-4 py-2 text-sm">
                    <span>{{ __($feature['label']) }} <span class="text-gray-500">· {{ __('Tahap :stage', ['stage' => $feature['stage']]) }}</span></span>
                    <x-ui.badge :status="$feature['status']" />
                </li>
            @endforeach
        </ul>
    </x-ui.card>
</x-layouts.app>
