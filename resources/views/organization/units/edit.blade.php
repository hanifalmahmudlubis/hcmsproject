<x-layouts.app :title="__('Ubah Unit')">
    <x-ui.page-header :title="__('Ubah Unit: :name', ['name' => $unit->name])"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Struktur Unit Organisasi') => route('org-units.index'), __('Ubah') => null]" />
    <x-ui.card>
        @include('organization.units.form', ['unit' => $unit])
    </x-ui.card>
</x-layouts.app>
