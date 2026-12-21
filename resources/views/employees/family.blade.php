@php
    $relations = ['SPOUSE' => __('Pasangan'), 'CHILD' => __('Anak')];
@endphp
<x-layouts.app :title="__('Data Keluarga')">
    <x-ui.page-header :title="__('Data Keluarga')" :description="$employee->full_name"
        :breadcrumbs="[__('Beranda') => route('dashboard'), $employee->full_name => route('employees.show', $employee), __('Keluarga') => null]" />

    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <x-ui.card>
        @if ($members->isEmpty())
            <x-ui.empty-state icon="users" :title="__('Belum ada data keluarga')" />
        @else
            <ul class="divide-y divide-gray-200 text-sm">
                @foreach ($members as $m)
                    <li class="py-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span><span class="font-medium">{{ $m->name }}</span> · {{ $relations[$m->relation->value] }}
                                @if ($m->education_level) · {{ $m->education_level->value }}@endif</span>
                            <span class="text-gray-600">{{ $m->birth_date?->translatedFormat('j M Y') ?? '—' }}
                                @if ($m->is_dependent)<x-ui.badge color="info">{{ __('Tanggungan') }}</x-ui.badge>@endif</span>
                        </div>
                        @if ($canManage)
                            <details class="mt-2">
                                <summary class="cursor-pointer text-primary-700">{{ __('Ubah') }}</summary>
                                @include('employees.partials.family-form', ['member' => $m, 'action' => route('employees.family.update', [$employee, $m]), 'idPrefix' => 'm'.$loop->index.'_'])
                            </details>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>

    @if ($canManage)
        <x-ui.card :title="__('Tambah anggota keluarga')" class="mt-6">
            @include('employees.partials.family-form', ['member' => null, 'action' => route('employees.family.store', $employee), 'idPrefix' => 'new_'])
        </x-ui.card>
    @endif
</x-layouts.app>
