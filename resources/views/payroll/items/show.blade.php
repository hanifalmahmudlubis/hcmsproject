@php
    $rp = fn (int $v) => ($v < 0 ? '-' : '').'Rp '.number_format(abs($v), 0, ',', '.');
    $in = $item->calculation_snapshot['input'] ?? [];
    $meta = $item->calculation_snapshot['meta'] ?? [];
    $tax = $meta['tax'] ?? [];
    $kinds = ['EARNING' => __('Pendapatan'), 'DEDUCTION' => __('Potongan'), 'EMPLOYER' => __('Ditanggung perusahaan')];
    $run = $item->run;
    $pct = fn ($rate) => rtrim(rtrim(number_format((float) $rate * 100, 2, ',', '.'), '0'), ',').'%';
@endphp
<x-layouts.app :title="__('Rincian Payroll Karyawan')">
    <x-ui.page-header :title="$item->employee->full_name" :description="$item->employee->employee_number.' · '.sprintf('%02d/%d', $run->period->month, $run->period->year).' · '.$run->type->value"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Periode & Run Payroll') => route('payroll.runs.index'), __('Detail Run') => route('payroll.runs.show', $run), __('Rincian') => null]" />

    @foreach ($meta['flags'] ?? [] as $flag)
        <x-ui.alert type="danger" class="mb-2">{{ __('Anomali: :flag', ['flag' => $flag]) }}</x-ui.alert>
    @endforeach

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="grid content-start gap-6 lg:col-span-2">
            @foreach ($kinds as $kind => $kindLabel)
                @php $lines = $item->lines->filter(fn ($l) => $l->component->kind->value === $kind); @endphp
                @continue($lines->isEmpty())
                <x-ui.card :title="$kindLabel">
                    <table class="min-w-full text-sm">
                        <caption class="sr-only">{{ $kindLabel }}</caption>
                        <thead class="sr-only"><tr><th scope="col">{{ __('Komponen') }}</th><th scope="col">{{ __('Keterangan') }}</th><th scope="col">{{ __('Jumlah') }}</th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($lines as $line)
                                <tr>
                                    <td class="py-2 pr-4 text-gray-900">{{ $line->component->name }} <span class="font-mono text-xs text-gray-500">{{ $line->component->code }}</span></td>
                                    <td class="py-2 pr-4 text-gray-600">{{ trim(($line->quantity !== null ? rtrim(rtrim($line->quantity, '0'), '.').' ' : '').($line->note ?? '')) ?: '' }}</td>
                                    <td class="py-2 text-right tabular-nums text-gray-900">{{ $rp($line->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-ui.card>
            @endforeach

            <x-ui.card :title="__('Total')">
                <dl class="grid gap-3 text-sm sm:grid-cols-4">
                    <div><dt class="text-gray-600">{{ __('Bruto') }}</dt><dd class="font-medium tabular-nums">{{ $rp($item->gross) }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Potongan') }}</dt><dd class="font-medium tabular-nums">{{ $rp($item->total_deduction) }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('PPh 21') }}</dt><dd class="font-medium tabular-nums">{{ $rp($item->pph21) }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('THP') }}</dt><dd class="font-semibold tabular-nums {{ $item->take_home_pay < 0 ? 'text-danger-600' : '' }}">{{ $rp($item->take_home_pay) }}</dd></div>
                </dl>
            </x-ui.card>
        </div>

        <x-ui.card :title="__('Dasar perhitungan')" class="content-start">
            <dl class="grid gap-3 text-sm">
                <div><dt class="text-gray-600">{{ __('Gaji pokok') }}</dt><dd class="tabular-nums text-gray-900">{{ $rp((int) ($in['basic_salary'] ?? 0)) }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Basis tunjangan kinerja (grade)') }}</dt><dd class="tabular-nums text-gray-900">{{ $rp((int) ($in['tukin_base'] ?? 0)) }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Kategori KPI') }}</dt><dd class="text-gray-900">{{ $in['kpi_category'] ?? __('Belum ada (pakai default)') }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Hari kerja aktif / periode') }}</dt><dd class="tabular-nums text-gray-900">{{ $in['workdays']['active'] ?? '—' }} / {{ $in['workdays']['period'] ?? '—' }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Alpha (cut-off :from–:to)', ['from' => $in['period']['cutoff_start'] ?? '', 'to' => $in['period']['cutoff_end'] ?? '']) }}</dt><dd class="tabular-nums text-gray-900">{{ $in['alpha_days'] ?? 0 }} {{ __('hari') }}</dd></div>
                <div>
                    <dt class="text-gray-600">{{ __('Lembur disetujui') }}</dt>
                    <dd class="text-gray-900">
                        @forelse ($in['overtime'] ?? [] as $ot)
                            <span class="block tabular-nums">{{ $ot['date'] }} · {{ intdiv($ot['minutes'], 60) }} {{ __('jam') }} {{ $ot['minutes'] % 60 }} {{ __('mnt') }}{{ $ot['day_type'] === 'REST_DAY' ? ' ('.__('hari libur').')' : '' }}</span>
                        @empty
                            —
                        @endforelse
                    </dd>
                </div>
                <div><dt class="text-gray-600">{{ __('Status PTKP') }}</dt><dd class="text-gray-900">{{ $in['employee']['ptkp_status'] ?? '—' }}</dd></div>
                <div>
                    <dt class="text-gray-600">{{ __('Metode pajak') }}</dt>
                    <dd class="text-gray-900">
                        @if (($tax['method'] ?? null) === 'TER')
                            {{ __('TER kategori :c, tarif :r', ['c' => $tax['ter_category'], 'r' => $pct($tax['ter_rate'])]) }}
                        @elseif (($tax['method'] ?? null) === 'ANNUAL')
                            {{ __('Tahunan (masa pajak terakhir)') }}
                        @else
                            —
                        @endif
                    </dd>
                </div>
                @isset($meta['bpjs_base'])
                    <div><dt class="text-gray-600">{{ __('Dasar upah BPJS') }}</dt><dd class="tabular-nums text-gray-900">{{ $rp((int) $meta['bpjs_base']['wage']) }}</dd></div>
                @endisset
                @if (! empty($in['adjustments']))
                    <div>
                        <dt class="text-gray-600">{{ __('Adjustment') }}</dt>
                        <dd class="text-gray-900">@foreach ($in['adjustments'] as $a)<span class="block tabular-nums">{{ $a['component'] }}: {{ $rp((int) $a['amount']) }}</span>@endforeach</dd>
                    </div>
                @endif
            </dl>
        </x-ui.card>
    </div>
</x-layouts.app>
