<x-layouts.app :title="__('Kelola Pelatihan')">
    <x-ui.page-header :title="__('Kelola Pelatihan')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Kelola Pelatihan') => null]">
        <x-slot:actions><x-ui.button :href="route('trainings.create')">{{ __('Tambah Pelatihan') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <x-ui.card>@include('training.partials.table', ['trainings' => $trainings])</x-ui.card>
</x-layouts.app>
