@php
    $rp = fn (int $v) => ($v < 0 ? '-' : '').'Rp '.number_format(abs($v), 0, ',', '.');
    $kinds = ['EARNING' => __('Pendapatan'), 'DEDUCTION' => __('Potongan'), 'EMPLOYER' => __('Kontribusi perusahaan (informasi, tidak memotong gaji)')];
    $periodLabel = \Carbon\Carbon::create($period->year, $period->month)->locale('id')->translatedFormat('F Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ __('Slip Gaji') }} {{ $periodLabel }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #111; }
        h1 { font-size: 14pt; margin: 0; }
        h2 { font-size: 11pt; margin: 14px 0 4px; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 3px 4px; vertical-align: top; }
        .lines td { border-bottom: 1px solid #ddd; }
        .num { text-align: right; white-space: nowrap; }
        .muted { color: #555; font-size: 9pt; }
        .total td { font-weight: bold; border-top: 2px solid #111; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td>
                <h1>{{ $company['name'] }}</h1>
                @if ($company['address'])<div class="muted">{{ $company['address'] }}</div>@endif
                @if ($company['npwp'])<div class="muted">{{ __('NPWP') }}: {{ $company['npwp'] }}</div>@endif
            </td>
            <td class="num">
                <strong>{{ __('SLIP GAJI') }}</strong><br>
                {{ $periodLabel }}<br>
                <span class="muted">{{ __('No. dokumen') }}: {{ $documentNumber }}</span>
            </td>
        </tr>
    </table>

    <table style="margin-top: 12px">
        <tr><td style="width: 30%">{{ __('No. karyawan') }}</td><td>{{ $item->employee->employee_number }}</td></tr>
        <tr><td>{{ __('Nama') }}</td><td>{{ $item->employee->full_name }}</td></tr>
        <tr><td>{{ __('Jabatan') }}</td><td>{{ $position?->name ?? '—' }}</td></tr>
        <tr><td>{{ __('Unit') }}</td><td>{{ $position?->orgUnit?->name ?? '—' }}</td></tr>
    </table>

    @foreach ($kinds as $kind => $label)
        @php $lines = $item->lines->filter(fn ($l) => $l->component->kind->value === $kind); @endphp
        @continue($lines->isEmpty())
        <h2>{{ $label }}</h2>
        <table class="lines">
            @foreach ($lines as $line)
                <tr><td>{{ $line->component->name }}</td><td class="num">{{ $rp($line->amount) }}</td></tr>
            @endforeach
        </table>
    @endforeach

    <table style="margin-top: 12px">
        <tr><td>{{ __('Total pendapatan (bruto)') }}</td><td class="num">{{ $rp($item->gross) }}</td></tr>
        <tr><td>{{ __('Total potongan') }}</td><td class="num">{{ $rp($item->total_deduction) }}</td></tr>
        <tr class="total"><td>{{ __('Take home pay') }}</td><td class="num">{{ $rp($item->take_home_pay) }}</td></tr>
    </table>

    <p class="muted" style="margin-top: 20px">{{ __('Dokumen ini dibuat oleh sistem dan sah tanpa tanda tangan. Bersifat rahasia.') }}</p>
</body>
</html>
