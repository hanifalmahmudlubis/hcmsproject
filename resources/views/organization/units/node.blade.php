{{-- Satu node pohon unit (rekursif). $node, $depth --}}
@php $active = ! $node->effective_to || $node->effective_to->toDateString() >= now(config('hcms.display_timezone'))->toDateString(); @endphp
<li class="mt-2">
    <div class="flex flex-wrap items-center gap-2 rounded-md border border-gray-200 bg-white px-3 py-2">
        <span class="font-medium text-gray-900">{{ $node->name }}</span>
        <span class="text-xs text-gray-600">{{ $node->code }}</span>
        <x-ui.badge color="info">{{ $node->level_name }}</x-ui.badge>
        @unless ($active)<x-ui.badge color="gray">{{ __('Nonaktif sejak :date', ['date' => $node->effective_to->translatedFormat('d M Y')]) }}</x-ui.badge>@endunless
        @can('org.manage')
            <a href="{{ route('org-units.edit', $node) }}" class="ml-auto text-sm text-primary-600 hover:underline">{{ __('Ubah') }}<span class="sr-only"> {{ $node->name }}</span></a>
        @endcan
    </div>
    @if ($node->children->isNotEmpty() && $depth < 32)
        <ul class="ml-4 border-l border-gray-200 pl-4">
            @foreach ($node->children as $child)
                @include('organization.units.node', ['node' => $child, 'depth' => $depth + 1])
            @endforeach
        </ul>
    @endif
</li>
