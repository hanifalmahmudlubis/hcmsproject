<x-layouts.app :title="__('Tambah Karyawan')">
    <x-ui.page-header :title="__('Tambah Karyawan')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Karyawan') => route('employees.index'), __('Tambah') => null]" />
    @include('employees.partials.form')
</x-layouts.app>
