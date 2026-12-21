<x-layouts.app :title="$training->title">
    <x-ui.page-header :title="$training->title" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pelatihan') => route('trainings.index'), __('Detail') => null]" />
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @error('register')<x-ui.alert type="danger" class="mb-4">{{ $message }}</x-ui.alert>@enderror
    <div class="grid gap-6">
        <x-ui.card :title="__('Ringkasan')">
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="text-gray-600">{{ __('Penyelenggara') }}</dt><dd class="text-gray-900">{{ $training->provider ?? '—' }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Jenis') }}</dt><dd class="text-gray-900">{{ $training->type->value === 'INTERNAL' ? __('Internal') : __('Eksternal') }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Jadwal') }}</dt><dd class="text-gray-900">{{ $training->start_date->toDateString() }} – {{ $training->end_date->toDateString() }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Kuota') }}</dt><dd class="text-gray-900 tabular-nums">{{ $training->active_participants_count }}/{{ $training->quota ?? '∞' }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Biaya') }}</dt><dd class="text-gray-900 tabular-nums">Rp {{ number_format($training->cost, 0, ',', '.') }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Pendaftaran Anda') }}</dt><dd>@if ($mine)<x-ui.badge :status="$mine->approvalRequest?->status->value ?? $mine->status->value" />@else — @endif</dd></div>
            </dl>
        </x-ui.card>

        @if (auth()->user()->employee)
            <x-ui.card :title="__('Pendaftaran')">
                @if (! $mine)
                    <form method="POST" action="{{ route('trainings.register', $training) }}" x-data="{ busy: false }" x-on:submit="busy = true">@csrf<x-ui.button x-bind:disabled="busy">{{ __('Daftar pelatihan') }}</x-ui.button></form>
                @elseif (in_array($mine->status->value, ['PENDING', 'RETURNED', 'APPROVED'], true))
                    <form method="POST" action="{{ route('trainings.cancel', $training) }}" x-on:submit="if (! confirm(@js(__('Batalkan pendaftaran?')))) $event.preventDefault()">@csrf @method('DELETE')<x-ui.button variant="danger">{{ __('Batalkan pendaftaran') }}</x-ui.button></form>
                @else
                    <p class="text-sm text-gray-600">{{ __('Tidak ada tindakan tersedia.') }}</p>
                @endif
            </x-ui.card>
        @endif

        @if ($manage)
            <x-ui.card :title="__('Peserta')">
                @error('status')<x-ui.alert type="danger" class="mb-3">{{ $message }}</x-ui.alert>@enderror
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 text-sm">
                    <caption class="sr-only">{{ __('Daftar peserta') }}</caption>
                    <thead class="text-left text-gray-600"><tr>
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('Karyawan') }}</th><th scope="col" class="py-2 pr-4 font-medium">{{ __('Status') }}</th>
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('Nilai') }}</th><th scope="col" class="py-2 font-medium">{{ __('Hasil & sertifikat') }}</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                    @forelse ($participants as $p)
                        <tr class="align-top"><td class="py-2 pr-4">{{ $p->employee->full_name }}</td><td class="py-2 pr-4"><x-ui.badge :status="$p->status->value" /></td><td class="py-2 pr-4">{{ $p->score ?? '—' }}</td>
                            <td class="py-2">
                                @if (in_array($p->status->value, ['APPROVED', 'ATTENDED', 'COMPLETED'], true))
                                    <form method="POST" action="{{ route('trainings.participants.result', [$training, $p->employee]) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf @method('PATCH')
                                        <select name="status" aria-label="{{ __('Status') }}" class="rounded-md border border-gray-300 px-2 py-1 text-sm"><option value="ATTENDED">{{ __('Hadir') }}</option><option value="COMPLETED">{{ __('Lulus/selesai') }}</option></select>
                                        <input name="score" type="number" step="0.01" min="0" max="100" aria-label="{{ __('Nilai') }}" class="w-20 rounded-md border border-gray-300 px-2 py-1 text-sm">
                                        <x-ui.button size="sm">{{ __('Simpan') }}</x-ui.button>
                                    </form>
                                    <form method="POST" action="{{ route('trainings.participants.certificate', [$training, $p->employee]) }}" enctype="multipart/form-data" class="mt-2 grid gap-2">
                                        @csrf
                                        <input name="name" value="{{ $training->title }}" aria-label="{{ __('Nama sertifikat') }}" required class="rounded-md border border-gray-300 px-2 py-1 text-sm">
                                        <input name="expires_at" type="date" aria-label="{{ __('Tanggal kedaluwarsa') }}" class="rounded-md border border-gray-300 px-2 py-1 text-sm">
                                        <input name="file" type="file" accept="application/pdf,image/jpeg,image/png" required aria-label="{{ __('Berkas sertifikat') }}" class="text-sm">
                                        <div><x-ui.button size="sm" variant="secondary">{{ __('Unggah sertifikat') }}</x-ui.button></div>
                                    </form>
                                @endif
                            </td></tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-gray-600">{{ __('Belum ada peserta.') }}</td></tr>
                    @endforelse
                    </tbody></table></div>
            </x-ui.card>
        @endif
    </div>
</x-layouts.app>
