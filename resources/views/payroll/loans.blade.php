@php $rp = fn (int $v) => ($v < 0 ? '-' : '').'Rp '.number_format(abs($v), 0, ',', '.'); @endphp
<x-layouts.app :title="__('Pinjaman Karyawan')">
    <x-ui.page-header :title="__('Pinjaman Karyawan')" :description="__('Cicilan dipotong otomatis saat run dihitung; sisa berkurang saat run dikunci.')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pinjaman Karyawan') => null]" />
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('Daftar pinjaman')" class="lg:col-span-2">
            @if ($loans->isEmpty())
                <x-ui.empty-state :title="__('Belum ada pinjaman')" />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <caption class="sr-only">{{ __('Daftar pinjaman karyawan') }}</caption>
                        <thead class="text-left text-gray-600">
                            <tr>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Karyawan') }}</th>
                                <th scope="col" class="py-2 pr-4 text-right font-medium">{{ __('Pokok') }}</th>
                                <th scope="col" class="py-2 pr-4 text-right font-medium">{{ __('Cicilan') }}</th>
                                <th scope="col" class="py-2 pr-4 text-right font-medium">{{ __('Sisa') }}</th>
                                <th scope="col" class="py-2 font-medium">{{ __('Mulai') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($loans as $l)
                                <tr>
                                    <td class="py-2 pr-4"><span class="font-mono text-xs">{{ $l->employee->employee_number }}</span> {{ $l->employee->full_name }}</td>
                                    <td class="py-2 pr-4 text-right tabular-nums">{{ $rp($l->principal) }}</td>
                                    <td class="py-2 pr-4 text-right tabular-nums">{{ $rp($l->installment) }}</td>
                                    <td class="py-2 pr-4 text-right font-medium tabular-nums">{{ $rp($l->remaining) }}</td>
                                    <td class="py-2 tabular-nums">{{ sprintf('%02d/%d', $l->startPeriod->month, $l->startPeriod->year) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $loans->links() }}</div>
            @endif
        </x-ui.card>

        <x-ui.card :title="__('Tambah pinjaman')" class="content-start">
            <form method="POST" action="{{ route('payroll.loans.store') }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                @include('employees.partials.select', ['name' => 'employee_id', 'label' => __('Karyawan'), 'required' => true, 'options' => $employees, 'placeholder' => __('Pilih karyawan')])
                <x-ui.input type="number" name="principal" :label="__('Pokok pinjaman (Rp)')" required min="1" step="1" />
                <x-ui.input type="number" name="installment" :label="__('Cicilan per bulan (Rp)')" required min="1" step="1" :hint="__('Tidak boleh melebihi pokok.')" />
                @include('employees.partials.select', ['name' => 'start_period_id', 'label' => __('Mulai dipotong'), 'required' => true, 'options' => $periods, 'placeholder' => __('Pilih periode')])
                <x-ui.button x-bind:disabled="busy">{{ __('Simpan') }}</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
