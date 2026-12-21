<x-layouts.app :title="__('Katalog Pelatihan')">
    <x-ui.page-header :title="__('Katalog Pelatihan')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pelatihan') => null]">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('training-enrollments.index')">{{ __('Pendaftaran Saya') }}</x-ui.button>
            <x-ui.button variant="secondary" :href="route('certifications.index')">{{ __('Sertifikasi Saya') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    <x-ui.card>
        @include('training.partials.table', ['trainings' => $trainings])
    </x-ui.card>
</x-layouts.app>
