<x-layouts.guest :title="__('Karir')">
    <x-ui.card :title="__('Lowongan Terbuka')">
        @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
        @forelse ($postings as $p)
            <a href="{{ route('careers.show', $p) }}" class="block border-b border-gray-100 py-3 last:border-0">
                <span class="font-medium text-primary-600 hover:underline">{{ $p->title }}</span>
                <span class="block text-xs text-gray-600">{{ __('Dibuka') }} {{ $p->open_date->toDateString() }}@if ($p->close_date) · {{ __('s.d.') }} {{ $p->close_date->toDateString() }}@endif</span>
            </a>
        @empty
            <x-ui.empty-state :title="__('Belum ada lowongan terbuka')" :description="__('Silakan cek kembali nanti.')" />
        @endforelse
    </x-ui.card>
</x-layouts.guest>
