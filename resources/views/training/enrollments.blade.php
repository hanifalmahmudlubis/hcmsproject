<x-layouts.app :title="__('Pendaftaran Pelatihan Saya')">
    <x-ui.page-header :title="__('Pendaftaran Pelatihan Saya')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pelatihan') => route('trainings.index'), __('Pendaftaran Saya') => null]" />
    <x-ui.card>
        @if ($enrollments->isEmpty())
            <x-ui.empty-state :title="__('Belum ada pendaftaran')" :description="__('Pilih pelatihan dari katalog.')" />
        @else
            <ul class="divide-y divide-gray-100 text-sm">
                @foreach ($enrollments as $e)
                    <li class="flex items-center justify-between gap-3 py-3">
                        <a href="{{ route('trainings.show', $e->training) }}" class="font-medium text-primary-600 hover:underline">{{ $e->training->title }}</a>
                        <x-ui.badge :status="$e->approvalRequest?->status->value ?? $e->status->value" />
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $enrollments->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
