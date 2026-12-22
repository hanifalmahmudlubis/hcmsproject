<x-layouts.app :title="__('Alur Approval')">
    <x-ui.page-header :title="__('Alur Approval')" :description="__('Urutan approver per jenis pengajuan (berurutan, tanpa paralel).')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengaturan') => null, __('Alur Approval') => null]" />

    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($flows as $type => $flow)
            <x-ui.card :title="\App\Domain\Approval\Enums\ApprovalRequestType::from($type)->label()">
                <x-slot:header>
                    <a href="{{ route('settings.approval-flows.edit', $type) }}" class="text-sm text-primary-600 hover:underline">{{ __('Ubah') }}<span class="sr-only"> {{ \App\Domain\Approval\Enums\ApprovalRequestType::from($type)->label() }}</span></a>
                </x-slot:header>
                @if (! $flow || $flow->steps->isEmpty())
                    <p class="text-sm text-gray-600">{{ __('Belum diatur — pengajuan jenis ini belum bisa disubmit.') }}</p>
                @else
                    <ol class="list-decimal space-y-1 ps-5 text-sm text-gray-900">
                        @foreach ($flow->steps as $step)
                            <li>
                                {{ $step->name }}
                                <span class="text-gray-600">({{ $step->approver_type->value }}{{ $step->approver_value !== null && $step->approver_type->value !== 'USER' ? ': '.$step->approver_value : '' }})</span>
                                @if ($step->condition)<x-ui.badge color="info">{{ __('bersyarat') }}</x-ui.badge>@endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-ui.card>
        @endforeach
    </div>
</x-layouts.app>
