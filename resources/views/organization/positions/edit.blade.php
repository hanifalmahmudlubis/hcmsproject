<x-layouts.app :title="__('Ubah Jabatan')">
    <x-ui.page-header :title="__('Ubah Jabatan: :name', ['name' => $position->name])"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Jabatan') => route('positions.index'), __('Ubah') => null]" />
    <x-ui.card>
        @include('organization.positions.form', ['position' => $position])
    </x-ui.card>
</x-layouts.app>
