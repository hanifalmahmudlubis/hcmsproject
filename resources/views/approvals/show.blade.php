@php
    $context = $approval->approvable instanceof \App\Domain\Approval\Contracts\Approvable ? $approval->approvable->approvalContext() : [];
@endphp
<x-layouts.app :title="__('Detail Persetujuan')">
    <x-ui.page-header :title="__('Pengajuan :type', ['type' => $approval->flow->request_type->label()])"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Persetujuan') => route('approvals.inbox'), __('Detail') => null]" />

    @if ($errors->any())
        <x-ui.alert type="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="grid gap-6 lg:col-span-2">
            <x-ui.card :title="__('Ringkasan')">
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-gray-600">{{ __('Pemohon') }}</dt><dd class="font-medium text-gray-900">{{ $approval->requester->full_name }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Status') }}</dt><dd><x-ui.badge :status="$approval->status->value" /></dd></div>
                    <div><dt class="text-gray-600">{{ __('Step aktif') }}</dt><dd class="text-gray-900">{{ $approval->current_step_sequence ? $approval->current_step_sequence.'. '.$approval->currentStepName() : '—' }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Diajukan') }}</dt><dd class="text-gray-900">{{ $approval->submitted_at->timezone(config('hcms.display_timezone'))->translatedFormat('d M Y H:i') }}</dd></div>
                    @foreach ($context as $key => $value)
                        <div><dt class="text-gray-600">{{ __(\Illuminate\Support\Str::headline($key)) }}</dt><dd class="text-gray-900">{{ is_bool($value) ? ($value ? __('Ya') : __('Tidak')) : (is_array($value) ? implode(', ', $value) : $value) }}</dd></div>
                    @endforeach
                </dl>
            </x-ui.card>

            <x-ui.card :title="__('Riwayat persetujuan')">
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
            </x-ui.card>
        </div>

        <div class="grid content-start gap-6">
            @if ($canAct)
                <x-ui.card :title="__('Tindakan')">
                    <form method="POST" x-data="{ busy: false }" x-on:submit="busy = true" class="grid gap-3">
                        @csrf
                        <input type="hidden" name="step" value="{{ $approval->current_step_sequence }}">
                        <div>
                            <label for="note" class="block text-sm font-medium text-gray-900">{{ __('Catatan') }}</label>
                            <textarea id="note" name="note" rows="3" maxlength="2000" aria-describedby="note-hint @error('note') note-error @enderror"
                                class="mt-1 block w-full rounded-md border px-3 py-2 text-base focus:outline-2 focus:outline-primary-600 sm:text-sm {{ $errors->has('note') ? 'border-danger-600' : 'border-gray-300' }}">{{ old('note') }}</textarea>
                            <p id="note-hint" class="mt-1 text-sm text-gray-600">{{ __('Wajib diisi untuk menolak atau mengembalikan.') }}</p>
                            @error('note')<p id="note-error" class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <x-ui.button formaction="{{ route('approvals.approve', $approval) }}" x-bind:disabled="busy">{{ __('Setujui') }}</x-ui.button>
                            <x-ui.button variant="secondary" formaction="{{ route('approvals.return', $approval) }}" x-bind:disabled="busy">{{ __('Kembalikan') }}</x-ui.button>
                            <x-ui.button variant="danger" formaction="{{ route('approvals.reject', $approval) }}" x-bind:disabled="busy">{{ __('Tolak') }}</x-ui.button>
                        </div>
                    </form>
                </x-ui.card>
            @endif

            @if ($isRequester && in_array($approval->status->value, ['PENDING', 'RETURNED', 'APPROVED'], true))
                <x-ui.card :title="__('Pengajuan saya')">
                    <div class="flex flex-wrap gap-2">
                        @if ($approval->status->value === 'RETURNED')
                            <form method="POST" action="{{ route('approvals.resubmit', $approval) }}" x-data="{ busy: false }" x-on:submit="busy = true">
                                @csrf
                                <x-ui.button x-bind:disabled="busy">{{ __('Kirim ulang') }}</x-ui.button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('approvals.cancel', $approval) }}" x-data="{ busy: false }" x-on:submit="busy = true">
                            @csrf
                            <x-ui.button variant="danger" x-bind:disabled="busy">{{ $approval->status->value === 'APPROVED' ? __('Ajukan pembatalan') : __('Batalkan') }}</x-ui.button>
                        </form>
                    </div>
                </x-ui.card>
            @endif
        </div>
    </div>
</x-layouts.app>
