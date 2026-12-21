{{-- @include('approvals.partials.cancel-form', ['action' => url, 'status' => status pengajuan]) — hanya untuk pemilik. --}}
@if (in_array($status, ['PENDING', 'RETURNED', 'APPROVED'], true))
    <x-ui.card :title="__('Pembatalan')">
        <form method="POST" action="{{ $action }}" class="grid gap-3" x-data="{ busy: false }"
            x-on:submit="if (! confirm(@js(__('Batalkan pengajuan ini?')))) { $event.preventDefault() } else { busy = true }">
            @csrf
            <div>
                <label for="note" class="block text-sm font-medium text-gray-900">{{ __('Catatan') }}</label>
                <textarea id="note" name="note" rows="2" maxlength="1000" @error('note') aria-invalid="true" aria-describedby="note-error" @enderror
                    class="mt-1 block w-full rounded-md border px-3 py-2 text-base shadow-sm focus:outline-2 focus:outline-primary-600 sm:text-sm {{ $errors->has('note') ? 'border-danger-600' : 'border-gray-300' }}">{{ old('note') }}</textarea>
                @error('note')<p id="note-error" class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
            </div>
            @if ($status === 'APPROVED')<p class="text-sm text-gray-600">{{ __('Pengajuan yang sudah disetujui perlu persetujuan pembatalan.') }}</p>@endif
            <div><x-ui.button variant="danger" x-bind:disabled="busy">{{ $status === 'APPROVED' ? __('Ajukan pembatalan') : __('Batalkan') }}</x-ui.button></div>
        </form>
    </x-ui.card>
@endif
