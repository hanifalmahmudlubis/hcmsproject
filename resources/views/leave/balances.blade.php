<x-layouts.app :title="__('Saldo Cuti')">
    <x-ui.page-header :title="__('Saldo Cuti')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengajuan Cuti') => route('leave-requests.index'), __('Saldo') => null]">
        <x-slot:actions><x-ui.button :href="route('leave-requests.create')">{{ __('Ajukan Cuti') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    <x-ui.card :title="__('Saldo tahun :year', ['year' => $year])">
        @include('leave.partials.balances-table', ['balances' => $balances])
        <p class="mt-4 text-sm text-gray-600">{{ __('Tersedia = hak + sisa tahun lalu (belum hangus) − terpakai − dalam proses persetujuan.') }}</p>
    </x-ui.card>
</x-layouts.app>
