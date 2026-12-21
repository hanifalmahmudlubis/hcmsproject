<x-layouts.app :title="__('Tim Saya')">
    <x-ui.page-header :title="__('Tim Saya')" :description="__('Karyawan di bawah jabatan Anda.')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Tim Saya') => null]" />
    <x-ui.card>
        @include('employees.partials.list')
    </x-ui.card>
</x-layouts.app>
