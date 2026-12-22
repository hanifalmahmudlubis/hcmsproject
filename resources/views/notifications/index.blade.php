<x-layouts.app :title="__('Notifikasi')">
    <x-ui.page-header :title="__('Notifikasi')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Notifikasi') => null]">
        <x-slot:actions>
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <x-ui.button variant="secondary">{{ __('Tandai semua dibaca') }}</x-ui.button>
            </form>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        @if ($notifications->isEmpty())
            <x-ui.empty-state icon="bell" :title="__('Belum ada notifikasi')" />
        @else
            <ul class="divide-y divide-gray-100">
                @foreach ($notifications as $n)
                    <li class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between {{ $n->read_at ? '' : 'font-medium' }}">
                        <div class="text-sm">
                            @unless ($n->read_at)<span class="sr-only">{{ __('Belum dibaca:') }}</span>@endunless
                            @if (! empty($n->data['approval_request_id']))
                                <a href="{{ route('approvals.show', $n->data['approval_request_id']) }}" class="text-primary-600 hover:underline">{{ $n->data['message'] ?? '' }}</a>
                            @else
                                {{ $n->data['message'] ?? '' }}
                            @endif
                            <div class="text-xs text-gray-600">{{ $n->created_at->timezone(config('hcms.display_timezone'))->translatedFormat('d M Y H:i') }}</div>
                        </div>
                        @unless ($n->read_at)
                            <form method="POST" action="{{ route('notifications.read', $n->id) }}">
                                @csrf
                                <x-ui.button size="sm" variant="ghost">{{ __('Tandai dibaca') }}</x-ui.button>
                            </form>
                        @endunless
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $notifications->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
