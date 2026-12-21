@props(['title' => null])
<section {{ $attributes->merge(['class' => 'rounded-lg border border-gray-200 bg-white shadow-sm']) }}>
    @if ($title || isset($header))
        <header class="flex items-center justify-between gap-4 border-b border-gray-200 px-4 py-3 sm:px-6">
            @if ($title)<h2 class="text-base font-semibold text-gray-900">{{ $title }}</h2>@endif
            {{ $header ?? '' }}
        </header>
    @endif
    <div class="px-4 py-4 sm:px-6">{{ $slot }}</div>
    @isset($footer)
        <footer class="border-t border-gray-200 px-4 py-3 sm:px-6">{{ $footer }}</footer>
    @endisset
</section>
