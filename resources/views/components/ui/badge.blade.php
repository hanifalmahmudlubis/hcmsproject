@props(['status' => null, 'color' => null])
@php
    // Mapping status tunggal — docs/16 §6. Teks selalu ada (tidak hanya warna).
    $map = [
        'DRAFT' => ['gray', 'Draf'], 'PENDING' => ['warning', 'Menunggu'], 'RETURNED' => ['info', 'Perlu Revisi'],
        'APPROVED' => ['success', 'Disetujui'], 'REJECTED' => ['danger', 'Ditolak'], 'CANCELLED' => ['gray', 'Dibatalkan'],
        'CANCEL_PENDING' => ['warning', 'Menunggu Pembatalan'],
        'HADIR' => ['success', 'Hadir'], 'TELAT' => ['warning', 'Telat'], 'PULANG_CEPAT' => ['warning', 'Pulang Cepat'],
        'ALPHA' => ['danger', 'Alpha'], 'CUTI' => ['info', 'Cuti'], 'IZIN' => ['info', 'Izin'], 'SAKIT' => ['info', 'Sakit'],
        'DINAS' => ['info', 'Dinas'], 'LIBUR' => ['gray', 'Libur'],
        'CALCULATED' => ['info', 'Dihitung'], 'REVIEWED' => ['info', 'Direview'], 'LOCKED' => ['warning', 'Dikunci'], 'PUBLISHED' => ['success', 'Dipublikasi'],
        'skeleton' => ['warning', 'Dalam pengembangan'], 'in_progress' => ['info', 'Sedang dikerjakan'], 'done' => ['success', 'Aktif'],
    ];
    [$tone, $label] = $map[$status] ?? [$color ?? 'gray', $status];
    $tones = [
        'gray' => 'bg-gray-100 text-gray-700 ring-gray-200', 'success' => 'bg-success-50 text-success-600 ring-green-200',
        'warning' => 'bg-warning-50 text-warning-600 ring-amber-200', 'danger' => 'bg-danger-50 text-danger-600 ring-red-200',
        'info' => 'bg-info-50 text-info-600 ring-sky-200',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset '.($tones[$tone] ?? $tones['gray'])]) }}>
    {{ $slot->isEmpty() ? __($label) : $slot }}
</span>
