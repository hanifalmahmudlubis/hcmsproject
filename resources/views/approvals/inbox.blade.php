<x-layouts.app :title="__('Persetujuan')">
    <x-ui.page-header :title="__('Persetujuan')" :description="__('Pengajuan yang menunggu tindakan Anda (termasuk delegasi & role).')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Persetujuan') => null]">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('approval-delegations.index')">{{ __('Delegasi') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
            <div class="min-w-56">
                @include('organization.partials.select', ['name' => 'type', 'label' => __('Jenis pengajuan'), 'placeholder' => __('Semua jenis'),
                    'selected' => $type?->value, 'options' => collect(\App\Domain\Approval\Enums\ApprovalRequestType::cases())->mapWithKeys(fn ($t) => [$t->value => __($t->value)])])
            </div>
            <x-ui.button variant="secondary">{{ __('Terapkan') }}</x-ui.button>
        </form>

        @if ($requests->isEmpty())
            <x-ui.empty-state icon="check-badge" :title="__('Tidak ada pengajuan yang menunggu')" :description="__('Semua pengajuan sudah ditindaklanjuti.')" />
        @else
            <ul class="divide-y divide-gray-100">
                @foreach ($requests as $item)
                    <li class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="font-medium text-gray-900">{{ $item->requester->full_name }}</div>
                            <div class="text-sm text-gray-600">
                                {{ __($item->flow->request_type->value) }} · {{ __('Step') }} {{ $item->current_step_sequence }}: {{ $item->currentStepName() }}
                                · {{ __('Diajukan') }} {{ $item->submitted_at->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-ui.badge :status="$item->status->value" />
                            <x-ui.button size="sm" :href="route('approvals.show', $item)">{{ __('Tinjau') }}<span class="sr-only"> {{ $item->requester->full_name }}</span></x-ui.button>
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $requests->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
