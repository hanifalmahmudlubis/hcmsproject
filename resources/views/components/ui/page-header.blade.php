@props(['title', 'description' => null, 'breadcrumbs' => []])
<div class="mb-6">
    @if ($breadcrumbs)
        <nav aria-label="{{ __('Breadcrumb') }}" class="mb-2">
            <ol class="flex flex-wrap items-center gap-1 text-sm text-gray-600">
                @foreach ($breadcrumbs as $label => $url)
                    <li class="flex items-center gap-1">
                        @if (! $loop->first)<x-ui.icon name="chevron-right" class="size-3.5 text-gray-400" />@endif
                        @if ($url && ! $loop->last)<a href="{{ $url }}" class="hover:text-gray-900 hover:underline">{{ $label }}</a>
                        @else<span @if ($loop->last) aria-current="page" @endif>{{ $label }}</span>@endif
                    </li>
                @endforeach
            </ol>
        </nav>
    @endif
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900">{{ $title }}</h1>
            @if ($description)<p class="mt-1 text-sm text-gray-600">{{ $description }}</p>@endif
        </div>
        @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
    </div>
</div>
