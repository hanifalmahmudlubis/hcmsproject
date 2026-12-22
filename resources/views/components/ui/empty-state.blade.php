@props(['title', 'description' => null, 'icon' => 'folder'])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <span class="grid size-14 place-items-center rounded-full bg-primary-50 text-primary-600"><x-ui.icon :name="$icon" class="size-7" /></span>
    <h3 class="mt-3 text-base font-semibold text-gray-900">{{ $title }}</h3>
    @if ($description)<p class="mt-1 max-w-md text-sm text-gray-600">{{ $description }}</p>@endif
    @isset($action)<div class="mt-4">{{ $action }}</div>@endisset
</div>
