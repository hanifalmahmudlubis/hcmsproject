@php
    $rp = fn (int $v) => ($v < 0 ? '-' : '').'Rp '.number_format(abs($v), 0, ',', '.');
    $steps = ['DRAFT', 'CALCULATED', 'REVIEWED', 'LOCKED', 'PUBLISHED'];
    $current = array_search($run->status->value, $steps, true);
    $status = $run->status->value;
    $periodLabel = \Carbon\Carbon::create($run->period->year, $run->period->month)->locale('id')->translatedFormat('F Y');
@endphp
<x-layouts.app :title="__('Detail Run Payroll')">
    <x-ui.page-header :title="__('Run :type — :period', ['type' => $run->type->value, 'period' => $periodLabel])"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Periode & Run Payroll') => route('payroll.runs.index'), __('Detail') => null]" />

    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @error('run')<x-ui.alert type="danger" class="mb-4">{{ $message }}</x-ui.alert>@enderror

    <nav aria-label="{{ __('Tahapan run') }}" class="mb-6">
        <ol class="flex flex-wrap items-center gap-2 text-sm">
            @foreach ($steps as $i => $step)
                <li class="flex items-center gap-2" @if ($i === $current) aria-current="step" @endif>
                    @if (! $loop->first)<span aria-hidden="true" class="text-gray-400">→</span>@endif
                    <span class="rounded-full px-3 py-1 {{ $i < $current ? 'bg-success-50 text-success-600' : ($i === $current ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-600') }}">
                        {{ \App\Domain\Payroll\Enums\PayrollRunStatus::from($step)->label() }}
                    </span>
                </li>
            @endforeach
        </ol>
    </nav>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('Ringkasan')" class="lg:col-span-2">
            <dl class="grid gap-3 text-sm sm:grid-cols-3">
                <div><dt class="text-gray-600">{{ __('Karyawan') }}</dt><dd class="font-medium tabular-nums text-gray-900">{{ number_format($totals['employees'], 0, ',', '.') }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Total bruto') }}</dt><dd class="font-medium tabular-nums text-gray-900">{{ $rp($totals['gross']) }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Total potongan') }}</dt><dd class="font-medium tabular-nums text-gray-900">{{ $rp($totals['total_deduction']) }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Total PPh 21') }}</dt><dd class="font-medium tabular-nums text-gray-900">{{ $rp($totals['pph21']) }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Total THP') }}</dt><dd class="font-semibold tabular-nums text-gray-900">{{ $rp($totals['take_home_pay']) }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Anomali') }}</dt><dd class="font-medium tabular-nums {{ $totals['anomalies'] ? 'text-danger-600' : 'text-gray-900' }}">{{ $totals['anomalies'] }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Dihitung') }}</dt><dd class="text-gray-900">{{ $run->calculated_at?->setTimezone(config('hcms.display_timezone'))->format('d/m/Y H:i') ?? '—' }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Dikunci') }}</dt><dd class="text-gray-900">{{ $run->locked_at ? $run->locked_at->setTimezone(config('hcms.display_timezone'))->format('d/m/Y H:i').' · '.$run->lockedBy?->name : '—' }}</dd></div>
            </dl>
        </x-ui.card>

        <x-ui.card :title="__('Aksi')">
            <div class="grid gap-3">
                @if (in_array($status, ['DRAFT', 'CALCULATED'], true))
                    @can('manage', $run)
                        <form method="POST" action="{{ route('payroll.runs.calculate', $run) }}" x-data="{ busy: false }" x-on:submit="busy = true">
                            @csrf
                            <x-ui.button class="w-full" x-bind:disabled="busy">{{ $status === 'DRAFT' ? __('Hitung') : __('Hitung ulang') }}</x-ui.button>
                        </form>
                    @endcan
                @endif
                @if ($status === 'CALCULATED')
                    @can('manage', $run)
                        <form method="POST" action="{{ route('payroll.runs.review', $run) }}">
                            @csrf
                            <x-ui.button variant="secondary" class="w-full">{{ __('Tandai sudah direview') }}</x-ui.button>
                        </form>
                    @endcan
                @endif
                @if ($status === 'REVIEWED')
                    @can('reopen', $run)
                        <form method="POST" action="{{ route('payroll.runs.reopen', $run) }}">
                            @csrf
                            <x-ui.button variant="secondary" class="w-full">{{ __('Kembalikan') }}</x-ui.button>
                        </form>
                    @endcan
                    @can('lock', $run)
                        <div x-data>
                            <x-ui.button type="button" variant="danger" class="w-full" x-on:click="$refs.lockDialog.showModal()">{{ __('Kunci') }}</x-ui.button>
                            <dialog x-ref="lockDialog" aria-labelledby="lock-title" class="w-full max-w-md rounded-lg p-0 shadow-xl backdrop:bg-gray-900/50">
                                <form method="POST" action="{{ route('payroll.runs.lock', $run) }}" class="grid gap-4 p-6" x-data="{ busy: false }" x-on:submit="busy = true">
                                    @csrf
                                    <h2 id="lock-title" class="text-lg font-semibold text-gray-900">{{ __('Kunci run payroll?') }}</h2>
                                    <p class="text-sm text-gray-700">
                                        {{ __('Setelah dikunci, perubahan hanya lewat adjustment periode berikutnya. Total THP :amount untuk :n karyawan.', ['amount' => $rp($totals['take_home_pay']), 'n' => number_format($totals['employees'], 0, ',', '.')]) }}
                                    </p>
                                    <div class="flex justify-end gap-2">
                                        <x-ui.button type="button" variant="secondary" x-on:click="$refs.lockDialog.close()">{{ __('Batal') }}</x-ui.button>
                                        <x-ui.button variant="danger" x-bind:disabled="busy">{{ __('Ya, kunci') }}</x-ui.button>
                                    </div>
                                </form>
                            </dialog>
                        </div>
                    @endcan
                @endif
                @if ($status === 'LOCKED')
                    @can('publish', $run)
                        <form method="POST" action="{{ route('payroll.runs.publish', $run) }}" x-data="{ busy: false }"
                            x-on:submit="if (! confirm(@js(__('Publikasikan slip gaji ke seluruh karyawan run ini?')))) { $event.preventDefault(); return; } busy = true">
                            @csrf
                            <x-ui.button class="w-full" x-bind:disabled="busy">{{ __('Publikasikan slip gaji') }}</x-ui.button>
                        </form>
                    @endcan
                @endif
                @if ($run->status->isImmutable())
                    @can('export', $run)
                        <x-ui.button variant="secondary" class="w-full" :href="route('payroll.reports.index')">{{ __('Laporan & export') }}</x-ui.button>
                    @endcan
                    <p class="text-sm text-gray-600">{{ __('Run sudah dikunci. Koreksi lewat adjustment periode berikutnya.') }}</p>
                @endif
            </div>
        </x-ui.card>
    </div>

    <x-ui.card :title="__('Rincian per karyawan')" class="mt-6">
        <x-slot:header>
            @if (request()->boolean('anomalies'))
                <a href="{{ route('payroll.runs.show', $run) }}" class="text-sm text-primary-600 hover:underline">{{ __('Tampilkan semua') }}</a>
            @else
                <a href="{{ route('payroll.runs.show', [$run, 'anomalies' => 1]) }}" class="text-sm text-primary-600 hover:underline">{{ __('Hanya anomali') }}</a>
            @endif
        </x-slot:header>
        @if ($items->isEmpty())
            <x-ui.empty-state :title="__('Belum ada rincian')" :description="__('Rincian muncul setelah run dihitung.')" />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <caption class="sr-only">{{ __('Rincian payroll per karyawan') }}</caption>
                    <thead class="text-left text-gray-600">
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('No. karyawan') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Nama') }}</th>
                            <th scope="col" class="py-2 pr-4 text-right font-medium">{{ __('Bruto') }}</th>
                            <th scope="col" class="py-2 pr-4 text-right font-medium">{{ __('Potongan') }}</th>
                            <th scope="col" class="py-2 pr-4 text-right font-medium">{{ __('PPh 21') }}</th>
                            <th scope="col" class="py-2 pr-4 text-right font-medium">{{ __('THP') }}</th>
                            <th scope="col" class="py-2 font-medium">{{ __('Anomali') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($items as $item)
                            @php $flags = json_decode($item->flags_json ?? 'null', true) ?? []; @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="py-2 pr-4 font-mono text-xs">{{ $item->employee->employee_number }}</td>
                                <td class="py-2 pr-4"><a href="{{ route('payroll.items.show', $item) }}" class="font-medium text-primary-600 hover:underline">{{ $item->employee->full_name }}</a></td>
                                <td class="py-2 pr-4 text-right tabular-nums">{{ $rp($item->gross) }}</td>
                                <td class="py-2 pr-4 text-right tabular-nums">{{ $rp($item->total_deduction) }}</td>
                                <td class="py-2 pr-4 text-right tabular-nums">{{ $rp($item->pph21) }}</td>
                                <td class="py-2 pr-4 text-right font-medium tabular-nums {{ $item->take_home_pay < 0 ? 'text-danger-600' : 'text-gray-900' }}">{{ $rp($item->take_home_pay) }}</td>
                                <td class="py-2">
                                    @foreach ($flags as $flag)<x-ui.badge color="danger">{{ $flag }}</x-ui.badge>@endforeach
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $items->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
