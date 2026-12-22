@props(['type' => 'info'])
@php
    $tones = ['success' => 'bg-success-50 text-success-600 border-green-200', 'warning' => 'bg-warning-50 text-warning-600 border-amber-200',
        'danger' => 'bg-danger-50 text-danger-600 border-red-200', 'info' => 'bg-info-50 text-info-600 border-sky-200'];
    $icons = ['success' => 'check-circle', 'warning' => 'exclamation-triangle', 'danger' => 'exclamation-triangle', 'info' => 'information-circle'];
@endphp
<div role="{{ in_array($type, ['danger', 'warning']) ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-md border px-4 py-3 text-sm '.($tones[$type] ?? $tones['info'])]) }}>
    <x-ui.icon :name="$icons[$type] ?? $icons['info']" class="size-5 shrink-0" />
    <div class="min-w-0 flex-1">{{ $slot }}</div>
</div>
