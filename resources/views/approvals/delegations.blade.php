@php $types = collect(\App\Domain\Approval\Enums\ApprovalRequestType::cases())->mapWithKeys(fn ($t) => [$t->value => __($t->value)]); @endphp
<x-layouts.app :title="__('Delegasi Persetujuan')">
    <x-ui.page-header :title="__('Delegasi Persetujuan')" :description="__('Alihkan wewenang persetujuan Anda sementara (mis. saat cuti).')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Persetujuan') => route('approvals.inbox'), __('Delegasi') => null]" />

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card :title="__('Delegasi saya')">
            @if ($delegations->isEmpty())
                <x-ui.empty-state icon="users" :title="__('Belum ada delegasi')" />
            @else
                <ul class="divide-y divide-gray-100">
                    @foreach ($delegations as $d)
                        <li class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="text-sm">
                                <div class="font-medium text-gray-900">{{ $d->delegator->name }} → {{ $d->delegatee->name }}</div>
                                <div class="text-gray-600">
                                    {{ $d->request_type ? __($d->request_type->value) : __('Semua jenis') }} ·
                                    {{ $d->start_date->translatedFormat('d M Y') }} – {{ $d->end_date->translatedFormat('d M Y') }}
                                </div>
                            </div>
                            @can('delete', $d)
                                <form method="POST" action="{{ route('approval-delegations.destroy', $d) }}" x-data="{ busy: false }" x-on:submit="busy = true">
                                    @csrf @method('DELETE')
                                    <x-ui.button size="sm" variant="secondary" x-bind:disabled="busy">{{ __('Hapus') }}<span class="sr-only"> {{ __('delegasi ke :name', ['name' => $d->delegatee->name]) }}</span></x-ui.button>
                                </form>
                            @endcan
                        </li>
                    @endforeach
                </ul>
                <div class="mt-4">{{ $delegations->links() }}</div>
            @endif
        </x-ui.card>

        <x-ui.card :title="__('Buat delegasi')">
            <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
                <div class="min-w-56 flex-1">
                    <x-ui.input name="q" type="search" :label="__('Cari penerima delegasi (nama/email)')" :value="$search" minlength="2" />
                </div>
                <x-ui.button variant="secondary">{{ __('Cari') }}</x-ui.button>
            </form>

            @if ($search !== '' && $candidates->isEmpty())
                <x-ui.alert class="mb-4">{{ __('Tidak ada user aktif yang cocok.') }}</x-ui.alert>
            @endif

            <form method="POST" action="{{ route('approval-delegations.store') }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                @include('organization.partials.select', ['name' => 'delegatee_id', 'label' => __('Penerima delegasi'), 'required' => true,
                    'placeholder' => $candidates->isEmpty() ? __('— Cari dulu di atas —') : __('— Pilih user —'),
                    'selected' => null, 'options' => $candidates->mapWithKeys(fn ($u) => [$u->public_id => "{$u->name} ({$u->email})"])])
                @include('organization.partials.select', ['name' => 'request_type', 'label' => __('Jenis pengajuan'), 'placeholder' => __('Semua jenis'),
                    'selected' => null, 'options' => $types])
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="start_date" type="date" :label="__('Mulai')" required :value="today()->toDateString()" />
                    <x-ui.input name="end_date" type="date" :label="__('Sampai')" required />
                </div>
                <div><x-ui.button x-bind:disabled="busy">{{ __('Simpan delegasi') }}</x-ui.button></div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
