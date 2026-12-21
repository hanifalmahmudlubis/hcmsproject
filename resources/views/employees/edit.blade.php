<x-layouts.app :title="__('Ubah Karyawan')">
    <x-ui.page-header :title="__('Ubah Karyawan')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Karyawan') => route('employees.index'), $employee->full_name => route('employees.show', $employee), __('Ubah') => null]" />
    @include('employees.partials.form')
</x-layouts.app>
