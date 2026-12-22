@php
    $rp = fn (int $v) => ($v < 0 ? '-' : '').'Rp '.number_format(abs($v), 0, ',', '.');
@endphp
<x-layouts.app :title="__('Slip Gaji')">
    <x-ui.page-header :title="__('Slip Gaji')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Slip Gaji') => null]" />

    @if ($items->isEmpty())
        <x-ui.card><x-ui.empty-state icon="banknotes" :title="__('Belum ada slip gaji')" :description="__('Slip muncul setelah payroll periode dipublikasi.')" /></x-ui.card>
    @else
        <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($items as $item)
                @php $period = $item->run->period; @endphp
                <li>
                    <x-ui.card class="h-full">
                        <div class="flex items-start justify-between gap-3">
                            <a href="{{ route('payslips.show', $item) }}" class="font-semibold text-primary-700 hover:underline">{{ \Carbon\Carbon::create($period->year, $period->month)->locale('id')->translatedFormat('F Y') }}</a>
                            @if ($item->run->type->value !== 'REGULAR')<x-ui.badge>{{ $item->run->type->value }}</x-ui.badge>@endif
                        </div>
                        <p class="mt-3 text-sm text-gray-600">{{ __('THP') }}</p>
                        <p class="tabular text-2xl font-semibold tracking-tight">{{ $rp($item->take_home_pay) }}</p>
                        <x-ui.button size="sm" variant="secondary" class="mt-4 w-full"
                            :href="\Illuminate\Support\Facades\URL::temporarySignedRoute('payslips.download', now()->addMinutes(5), ['payslip' => $item->public_id])">
                            {{ __('Unduh PDF') }}
                        </x-ui.button>
                    </x-ui.card>
                </li>
            @endforeach
        </ul>
        <div class="mt-5">{{ $items->links() }}</div>
    @endif
</x-layouts.app>
