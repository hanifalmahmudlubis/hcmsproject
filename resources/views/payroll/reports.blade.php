@php
    $formats = ['xlsx' => __('Rekap (Excel/CSV)'), 'bank_csv' => __('Transfer bank (CSV)'), 'bpjs' => __('Laporan BPJS'), 'pph21' => __('Laporan PPh 21')];
@endphp
<x-layouts.app :title="__('Laporan & Export Payroll')">
    <x-ui.page-header :title="__('Laporan & Export Payroll')" :description="__('Hanya run yang sudah dikunci atau dipublikasi. Setiap unduhan dicatat di audit log.')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Laporan & Export Payroll') => null]" />

    @error('run')<x-ui.alert type="danger" class="mb-4">{{ $message }}</x-ui.alert>@enderror

    <x-ui.card>
        @if ($runs->isEmpty())
            <x-ui.empty-state :title="__('Belum ada run yang dikunci')" :description="__('Laporan tersedia setelah run payroll dikunci.')" />
        @else
            <ul class="divide-y divide-gray-100">
                @foreach ($runs as $run)
                    <li class="flex flex-col gap-3 py-3 lg:flex-row lg:items-center lg:justify-between">
                        <div class="text-sm">
                            <a href="{{ route('payroll.runs.show', $run) }}" class="font-medium text-primary-600 hover:underline">
                                {{ \Carbon\Carbon::create($run->period->year, $run->period->month)->locale('id')->translatedFormat('F Y') }} — {{ $run->type->value }}
                            </a>
                            <x-ui.badge>{{ $run->status->label() }}</x-ui.badge>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($formats as $format => $label)
                                <x-ui.button size="sm" variant="secondary" :href="route('payroll.runs.export', [$run, 'format' => $format])">{{ $label }}</x-ui.button>
                            @endforeach
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $runs->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
