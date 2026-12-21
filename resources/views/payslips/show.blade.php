@php
    $rp = fn (int $v) => ($v < 0 ? '-' : '').'Rp '.number_format(abs($v), 0, ',', '.');
    $period = $item->run->period;
    $periodLabel = \Carbon\Carbon::create($period->year, $period->month)->locale('id')->translatedFormat('F Y');
    $kinds = ['EARNING' => __('Pendapatan'), 'DEDUCTION' => __('Potongan')];
@endphp
<x-layouts.app :title="__('Slip Gaji :period', ['period' => $periodLabel])">
    <x-ui.page-header :title="__('Slip Gaji :period', ['period' => $periodLabel])" :description="$item->employee->employee_number.' · '.$item->employee->full_name"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Slip Gaji') => route('payslips.index'), $periodLabel => null]">
        <x-slot:actions>
            <x-ui.button :href="\Illuminate\Support\Facades\URL::temporarySignedRoute('payslips.download', now()->addMinutes(5), ['payslip' => $item->public_id])">
                {{ __('Unduh PDF') }}
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-2">
        @foreach ($kinds as $kind => $label)
            @php $lines = $item->lines->filter(fn ($l) => $l->component->kind->value === $kind); @endphp
            <x-ui.card :title="$label">
                @if ($lines->isEmpty())
                    <p class="text-sm text-gray-600">—</p>
                @else
                    <table class="min-w-full text-sm">
                        <caption class="sr-only">{{ $label }}</caption>
                        <thead class="sr-only"><tr><th scope="col">{{ __('Komponen') }}</th><th scope="col">{{ __('Jumlah') }}</th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($lines as $line)
                                <tr>
                                    <td class="py-2 pr-4 text-gray-900">{{ $line->component->name }}</td>
                                    <td class="py-2 text-right tabular-nums text-gray-900">{{ $rp($line->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </x-ui.card>
        @endforeach
    </div>

    <x-ui.card :title="__('Ringkasan')" class="mt-6">
        <dl class="grid gap-3 text-sm sm:grid-cols-3">
            <div><dt class="text-gray-600">{{ __('Pendapatan (bruto)') }}</dt><dd class="font-medium tabular-nums text-gray-900">{{ $rp($item->gross) }}</dd></div>
            <div><dt class="text-gray-600">{{ __('Potongan') }}</dt><dd class="font-medium tabular-nums text-gray-900">{{ $rp($item->total_deduction) }}</dd></div>
            <div><dt class="text-gray-600">{{ __('Take home pay') }}</dt><dd class="text-lg font-semibold tabular-nums text-gray-900">{{ $rp($item->take_home_pay) }}</dd></div>
        </dl>
    </x-ui.card>
</x-layouts.app>
