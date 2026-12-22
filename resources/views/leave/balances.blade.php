<x-layouts.app :title="__('Saldo Cuti')">
    <x-ui.page-header :title="__('Saldo Cuti')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengajuan Cuti') => route('leave-requests.index'), __('Saldo') => null]">
        <x-slot:actions><x-ui.button :href="route('leave-requests.create')">{{ __('Ajukan Cuti') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    @php $service = app(\App\Domain\Leave\Services\LeaveBalanceService::class); @endphp
    <div class="mb-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($balances as $b)
            @php $left = $service->available($b); $quota = $b->entitled + $b->carried_over; @endphp
            <x-ui.card>
                <p class="text-sm text-gray-600">{{ $b->leaveType->name }}</p>
                <p class="tabular mt-1 text-3xl font-semibold tracking-tight">{{ $left }} <span class="text-base font-normal text-gray-600">{{ __('hari tersedia') }}</span></p>
                <div class="mt-4 h-2 overflow-hidden rounded-full bg-primary-100" aria-hidden="true"><div class="h-full rounded-full bg-primary-600" style="width: {{ $quota ? min(100, intdiv($left * 100, $quota)) : 0 }}%"></div></div>
            </x-ui.card>
        @endforeach
    </div>

    <x-ui.card :title="__('Rincian saldo tahun :year', ['year' => $year])">
        @include('leave.partials.balances-table', ['balances' => $balances])
        <p class="mt-4 text-sm text-gray-600">{{ __('Tersedia = hak + sisa tahun lalu (belum hangus) − terpakai − dalam proses persetujuan.') }}</p>
    </x-ui.card>
</x-layouts.app>
