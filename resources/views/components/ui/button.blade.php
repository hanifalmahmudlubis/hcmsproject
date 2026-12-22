@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'submit', 'loading' => false])
@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-md font-medium transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-60';
    $variants = [
        'primary' => 'bg-primary-600 text-white hover:bg-primary-700 focus-visible:outline-primary-600',
        'secondary' => 'border border-gray-300 bg-white text-gray-800 hover:border-primary-200 hover:bg-primary-50 hover:text-primary-700 focus-visible:outline-primary-600',
        'danger' => 'bg-danger-600 text-white hover:bg-red-800 focus-visible:outline-danger-600',
        'ghost' => 'text-gray-700 hover:bg-gray-100 focus-visible:outline-primary-600',
    ];
    $sizes = ['sm' => 'px-3 py-1.5 text-sm min-h-11 sm:min-h-9', 'md' => 'px-4 py-2 text-sm min-h-11 sm:min-h-10', 'lg' => 'px-5 py-3 text-base min-h-12'];
    $classes = $base.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }} @if ($loading) disabled aria-busy="true" @endif>
        @if ($loading)
            <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"/><path d="M4 12a8 8 0 0 1 8-8" stroke="currentColor" stroke-width="4" class="opacity-75"/></svg>
        @endif
        {{ $slot }}
    </button>
@endif
