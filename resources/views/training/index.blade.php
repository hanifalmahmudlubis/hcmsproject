<x-layouts.app :title="__('Katalog Pelatihan')">
    <x-ui.page-header :title="__('Katalog Pelatihan')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pelatihan') => null]">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('training-enrollments.index')">{{ __('Pendaftaran Saya') }}</x-ui.button>
            <x-ui.button variant="secondary" :href="route('certifications.index')">{{ __('Sertifikasi Saya') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    @if ($trainings->isEmpty())
        <x-ui.card><x-ui.empty-state icon="academic-cap" :title="__('Belum ada pelatihan')" /></x-ui.card>
    @else
        <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($trainings as $t)
                <li>
                    <a href="{{ route('trainings.show', $t) }}" class="flex h-full flex-col rounded-lg border border-gray-200 bg-white p-5 shadow-sm transition-colors duration-150 hover:border-primary-200 hover:bg-primary-50">
                        <span class="flex items-start justify-between gap-3">
                            <span class="grid size-11 place-items-center rounded-md bg-primary-50 text-primary-600"><x-ui.icon name="academic-cap" class="size-6" /></span>
                            <x-ui.badge color="info">{{ $t->type->value === 'INTERNAL' ? __('Internal') : __('Eksternal') }}</x-ui.badge>
                        </span>
                        <span class="mt-4 font-semibold">{{ $t->title }}</span>
                        <span class="tabular mt-3 grid gap-1.5 text-sm text-gray-600">
                            <span class="flex items-center gap-2"><x-ui.icon name="calendar-days" class="size-4" />{{ $t->start_date->locale('id')->translatedFormat('d M Y') }} – {{ $t->end_date->locale('id')->translatedFormat('d M Y') }}</span>
                            <span class="flex items-center gap-2"><x-ui.icon name="users" class="size-4" />{{ __('Peserta') }} {{ $t->active_participants_count }}/{{ $t->quota ?? '∞' }}</span>
                            <span class="flex items-center gap-2"><x-ui.icon name="banknotes" class="size-4" />Rp {{ number_format($t->cost, 0, ',', '.') }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-5">{{ $trainings->links() }}</div>
    @endif
</x-layouts.app>
