<x-layouts.app :title="__('Kalender Cuti Tim')">
    <x-ui.page-header :title="__('Kalender Cuti Tim')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Kalender Cuti Tim') => null]" />

    <x-ui.card :title="$month->locale('id')->translatedFormat('F Y')">
        <div class="mb-4 flex flex-wrap items-end gap-2">
            <x-ui.button variant="secondary" :href="route('leave-calendar.index', ['month' => $month->subMonth()->format('Y-m')])">‹ {{ __('Bulan sebelumnya') }}</x-ui.button>
            <form method="GET" action="{{ route('leave-calendar.index') }}" class="flex items-end gap-2">
                <x-ui.input type="month" name="month" :label="__('Bulan')" :value="$month->format('Y-m')" />
                <x-ui.button variant="secondary">{{ __('Tampilkan') }}</x-ui.button>
            </form>
            <x-ui.button variant="secondary" :href="route('leave-calendar.index', ['month' => $month->addMonth()->format('Y-m')])">{{ __('Bulan berikutnya') }} ›</x-ui.button>
        </div>

        @if (empty($days))
            <x-ui.empty-state :title="__('Tidak ada cuti tim di bulan ini')" />
        @else
            <ul class="divide-y divide-gray-100">
                @foreach ($days as $date => $leaves)
                    <li class="grid gap-2 py-3 sm:grid-cols-4">
                        <div class="text-sm font-medium text-gray-900">{{ \Carbon\CarbonImmutable::parse($date)->locale('id')->translatedFormat('D, d M Y') }}</div>
                        <ul class="flex flex-wrap gap-2 sm:col-span-3">
                            @foreach ($leaves as $l)
                                <li class="inline-flex items-center gap-2 rounded-md bg-gray-50 px-2 py-1 text-sm">
                                    <span class="text-gray-900">{{ $l->employee->full_name }}</span>
                                    <span class="text-gray-600">· {{ $l->leaveType->name }}</span>
                                    <x-ui.badge :status="$l->status->value" />
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</x-layouts.app>
