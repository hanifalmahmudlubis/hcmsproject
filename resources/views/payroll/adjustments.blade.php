@php $rp = fn (int $v) => ($v < 0 ? '-' : '').'Rp '.number_format(abs($v), 0, ',', '.'); @endphp
<x-layouts.app :title="__('Adjustment Payroll')">
    <x-ui.page-header :title="__('Adjustment Payroll')" :description="__('Koreksi untuk run yang sudah dikunci dicatat ke periode berikutnya.')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Adjustment Payroll') => null]">
        <x-slot:actions>
            @can('payroll.manage')
                <x-ui.button variant="secondary" :href="route('payroll.loans.index')">{{ __('Pinjaman karyawan') }}</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('Daftar adjustment')" class="lg:col-span-2">
            @if ($adjustments->isEmpty())
                <x-ui.empty-state :title="__('Belum ada adjustment')" />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <caption class="sr-only">{{ __('Daftar adjustment payroll') }}</caption>
                        <thead class="text-left text-gray-600">
                            <tr>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Karyawan') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Periode') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Komponen') }}</th>
                                <th scope="col" class="py-2 pr-4 text-right font-medium">{{ __('Jumlah') }}</th>
                                <th scope="col" class="py-2 font-medium">{{ __('Alasan') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($adjustments as $a)
                                <tr>
                                    <td class="py-2 pr-4"><span class="font-mono text-xs">{{ $a->employee->employee_number }}</span> {{ $a->employee->full_name }}</td>
                                    <td class="py-2 pr-4 tabular-nums">{{ sprintf('%02d/%d', $a->targetPeriod->month, $a->targetPeriod->year) }}</td>
                                    <td class="py-2 pr-4 font-mono text-xs">{{ $a->component->code }}</td>
                                    <td class="py-2 pr-4 text-right tabular-nums">{{ $rp($a->amount) }}</td>
                                    <td class="py-2 text-gray-700">{{ $a->reason }} <span class="block text-xs text-gray-500">{{ $a->creator?->name }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $adjustments->links() }}</div>
            @endif
        </x-ui.card>

        <x-ui.card :title="__('Tambah adjustment')" class="content-start">
            <form method="POST" action="{{ route('payroll.adjustments.store') }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                @include('employees.partials.select', ['name' => 'employee_id', 'label' => __('Karyawan'), 'required' => true, 'options' => $employees, 'placeholder' => __('Pilih karyawan')])
                @include('employees.partials.select', ['name' => 'target_period_id', 'label' => __('Periode target'), 'required' => true, 'options' => $periods, 'placeholder' => __('Pilih periode')])
                @include('employees.partials.select', ['name' => 'component', 'label' => __('Komponen'), 'required' => true, 'options' => $components, 'placeholder' => __('Pilih komponen')])
                <x-ui.input type="number" name="amount" :label="__('Jumlah (Rp)')" required step="1" :hint="__('Rupiah bulat. Negatif untuk mengurangi, mis. -150000.')" />
                <div>
                    <label for="reason" class="block text-sm font-medium text-gray-900">{{ __('Alasan') }} <span class="text-danger-600" aria-hidden="true">*</span></label>
                    <textarea id="reason" name="reason" rows="3" maxlength="1000" required @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror
                        class="mt-1 block w-full rounded-md border px-3 py-2 text-base shadow-sm focus:outline-2 focus:outline-primary-600 sm:text-sm {{ $errors->has('reason') ? 'border-danger-600' : 'border-gray-300' }}">{{ old('reason') }}</textarea>
                    @error('reason')<p id="reason-error" class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <x-ui.button x-bind:disabled="busy">{{ __('Simpan') }}</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
