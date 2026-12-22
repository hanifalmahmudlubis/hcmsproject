{{-- @include('approvals.partials.history', ['approval' => ApprovalRequest dengan actions.actor & actions.onBehalfOf]) --}}
<x-ui.card :title="__('Riwayat persetujuan')">
    @if (! $approval || $approval->actions->isEmpty())
        <p class="text-sm text-gray-600">{{ __('Belum ada riwayat.') }}</p>
    @else
        <ol class="relative border-s border-gray-200 ps-4">
            @foreach ($approval->actions as $action)
                <li class="mb-4 last:mb-0">
                    <div class="text-sm font-medium text-gray-900">
                        {{ __($action->action->value) }} @if ($action->step_sequence)<span class="text-gray-600">· {{ __('Step') }} {{ $action->step_sequence }}</span>@endif
                    </div>
                    <div class="text-sm text-gray-600">
                        {{ $action->actor?->name ?? __('Sistem') }}
                        @if ($action->onBehalfOf) {{ __('atas nama :name', ['name' => $action->onBehalfOf->name]) }} @endif
                        · <time datetime="{{ $action->created_at->toIso8601String() }}">{{ $action->created_at->timezone(config('hcms.display_timezone'))->translatedFormat('d M Y H:i') }}</time>
                    </div>
                    @if ($action->note)<p class="mt-1 whitespace-pre-line text-sm text-gray-800">{{ $action->note }}</p>@endif
                </li>
            @endforeach
        </ol>
    @endif
</x-ui.card>
