@php
    $rp = fn (int $v) => ($v < 0 ? '-' : '').'Rp '.number_format(abs($v), 0, ',', '.');
@endphp
<x-layouts.app :title="__('Slip Gaji')">
    <x-ui.page-header :title="__('Slip Gaji')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Slip Gaji') => null]" />

    <x-ui.card>
        @if ($items->isEmpty())
            <x-ui.empty-state icon="banknotes" :title="__('Belum ada slip gaji')" :description="__('Slip muncul setelah payroll periode dipublikasi.')" />
        @else
            <ul class="divide-y divide-gray-100">
                @foreach ($items as $item)
                    @php $period = $item->run->period; @endphp
                    <li class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="text-sm">
                            <a href="{{ route('payslips.show', $item) }}" class="font-medium text-primary-600 hover:underline">
                                {{ \Carbon\Carbon::create($period->year, $period->month)->locale('id')->translatedFormat('F Y') }}
                            </a>
                            @if ($item->run->type->value !== 'REGULAR')<x-ui.badge>{{ $item->run->type->value }}</x-ui.badge>@endif
                            <div class="tabular-nums text-gray-600">{{ __('THP') }} {{ $rp($item->take_home_pay) }}</div>
                        </div>
                        <x-ui.button size="sm" variant="secondary"
                            :href="\Illuminate\Support\Facades\URL::temporarySignedRoute('payslips.download', now()->addMinutes(5), ['payslip' => $item->public_id])">
                            {{ __('Unduh PDF') }}
                        </x-ui.button>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $items->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
