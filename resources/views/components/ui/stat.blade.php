@props(['label', 'value', 'icon' => 'chart-bar', 'hint' => null, 'href' => null])
{{-- Kartu angka (docs/16 §5). Dengan href seluruh kartu menjadi satu tautan. --}}
@php $tag = $href ? 'a' : 'div'; @endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'flex flex-col gap-3 rounded-lg border border-gray-200 bg-white p-4 sm:flex-row sm:gap-4 sm:p-5 shadow-sm'.($href ? ' transition-colors duration-150 hover:border-primary-200 hover:bg-primary-50' : '')]) }}>
    <span class="grid size-11 shrink-0 place-items-center rounded-md bg-primary-50 text-primary-600"><x-ui.icon :name="$icon" class="size-6" /></span>
    <span class="min-w-0">
        <span class="block text-sm text-gray-600">{{ $label }}</span>
        <span class="tabular mt-0.5 block text-xl font-semibold text-gray-900">{{ $value }}</span>
        @if ($hint)<span class="mt-0.5 block text-xs text-gray-600">{{ $hint }}</span>@endif
    </span>
</{{ $tag }}>
