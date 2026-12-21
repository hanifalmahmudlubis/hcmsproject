{{-- Node bagan (rekursif): $node (Position), $depth --}}
<li class="mt-3">
    <div class="inline-block min-w-56 max-w-2xl rounded-md border {{ $node->is_structural ? 'border-primary-600' : 'border-gray-200' }} bg-white px-3 py-2 shadow-sm">
        <div class="flex flex-wrap items-center gap-2">
            <span class="font-medium text-gray-900">{{ $node->name }}</span>
            @if ($node->bod_level)<x-ui.badge color="info">{{ $node->bod_level->label() }}</x-ui.badge>@endif
        </div>
        <div class="text-xs text-gray-600">{{ $node->orgUnit->name }}</div>
        <div class="mt-1 flex flex-wrap gap-2 text-sm">@include('organization.partials.holders', ['holders' => $node->holders])</div>
    </div>
    @if ($node->childPositions->isNotEmpty() && $depth < 32)
        <ul class="ml-4 border-l-2 border-gray-300 pl-4">
            @foreach ($node->childPositions as $child)
                @include('organization.chart-node', ['node' => $child, 'depth' => $depth + 1])
            @endforeach
        </ul>
    @endif
</li>
