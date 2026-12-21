<x-layouts.app :title="__('Jabatan')">
    <x-ui.page-header :title="__('Jabatan')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Jabatan') => null]" />

    <div class="grid gap-6">
        <x-ui.card :title="__('Daftar jabatan')">
            <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
                <div class="min-w-64">
                    @include('organization.partials.select', ['name' => 'unit', 'label' => __('Filter unit'), 'placeholder' => __('Semua unit'),
                        'selected' => request('unit'), 'options' => $units->mapWithKeys(fn ($u) => [$u->code => "{$u->code} — {$u->name}"])])
                </div>
                <x-ui.button variant="secondary">{{ __('Terapkan') }}</x-ui.button>
            </form>
            @if ($positions->isEmpty())
                <x-ui.empty-state :title="__('Belum ada jabatan')" />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <caption class="sr-only">{{ __('Daftar jabatan') }}</caption>
                        <thead class="text-left text-gray-600">
                            <tr>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Jabatan') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Unit') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Level') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Atasan') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Lembur') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Pemegang') }}</th>
                                <th scope="col" class="py-2"><span class="sr-only">{{ __('Aksi') }}</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($positions as $position)
                                <tr class="align-top">
                                    <td class="py-2 pr-4"><div class="font-medium text-gray-900">{{ $position->name }}</div><div class="text-xs text-gray-600">{{ $position->code }}</div></td>
                                    <td class="py-2 pr-4">{{ $position->orgUnit->name }}</td>
                                    <td class="py-2 pr-4">{{ $position->bod_level?->label() ?? __('Non-struktural') }}</td>
                                    <td class="py-2 pr-4">{{ $position->parentPosition?->name ?? '—' }}</td>
                                    <td class="py-2 pr-4">{{ $position->overtime_eligible ? __('Ya') : __('Tidak') }}</td>
                                    <td class="py-2 pr-4"><div class="flex flex-col gap-1">@include('organization.partials.holders', ['holders' => $position->holders])</div></td>
                                    <td class="py-2"><a href="{{ route('positions.edit', $position) }}" class="text-primary-600 hover:underline">{{ __('Ubah') }}<span class="sr-only"> {{ $position->name }}</span></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $positions->links() }}</div>
            @endif
        </x-ui.card>

        <x-ui.card :title="__('Tambah jabatan')">
            @include('organization.positions.form', ['position' => null])
        </x-ui.card>
    </div>
</x-layouts.app>
