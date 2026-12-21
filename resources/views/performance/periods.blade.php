<x-layouts.app :title="__('Periode Penilaian Kinerja')">
    <x-ui.page-header :title="__('Periode Penilaian Kinerja')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Periode Penilaian Kinerja') => null]" />
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @error('status')<x-ui.alert type="danger" class="mb-4">{{ $message }}</x-ui.alert>@enderror

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            @if ($periods->isEmpty())
                <x-ui.empty-state :title="__('Belum ada periode')" :description="__('Buat periode lalu buka untuk memulai penilaian.')" />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <caption class="sr-only">{{ __('Daftar periode penilaian') }}</caption>
                        <thead class="text-left text-gray-600"><tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Nama') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Rentang') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Status') }}</th>
                            <th scope="col" class="py-2 font-medium">{{ __('Aksi') }}</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($periods as $p)
                                <tr>
                                    <td class="py-2 pr-4">{{ $p->name }} <span class="text-gray-500">({{ $p->reviews_count }})</span></td>
                                    <td class="py-2 pr-4 whitespace-nowrap">{{ $p->start_date->toDateString() }} – {{ $p->end_date->toDateString() }}</td>
                                    <td class="py-2 pr-4"><x-ui.badge :color="$p->status->value === 'OPEN' ? 'success' : 'gray'">{{ __(['DRAFT'=>'Draf','OPEN'=>'Terbuka','CLOSED'=>'Ditutup'][$p->status->value]) }}</x-ui.badge></td>
                                    <td class="py-2">
                                        @if ($p->status->value !== 'CLOSED')
                                            <form method="POST" action="{{ route($p->status->value === 'DRAFT' ? 'performance.periods.open' : 'performance.periods.close', $p) }}">
                                                @csrf
                                                <x-ui.button size="sm" variant="secondary">{{ $p->status->value === 'DRAFT' ? __('Buka') : __('Tutup') }}</x-ui.button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $periods->links() }}</div>
            @endif
        </x-ui.card>

        <x-ui.card :title="__('Periode Baru')">
            <form method="POST" action="{{ route('performance.periods.store') }}" class="grid gap-4">
                @csrf
                <x-ui.input name="name" :label="__('Nama periode')" required />
                <x-ui.input type="date" name="start_date" :label="__('Mulai')" required />
                <x-ui.input type="date" name="end_date" :label="__('Selesai')" required />
                <x-ui.button>{{ __('Simpan') }}</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
