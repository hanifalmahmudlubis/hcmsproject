<x-layouts.app :title="__('Karyawan')">
    <x-ui.page-header :title="__('Karyawan')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Karyawan') => null]">
        @can('create', \App\Domain\Employee\Models\Employee::class)
            <x-slot:actions><x-ui.button :href="route('employees.create')">{{ __('Tambah Karyawan') }}</x-ui.button></x-slot:actions>
        @endcan
    </x-ui.page-header>

    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <x-ui.card>
        <form method="GET" action="{{ route('employees.index') }}" class="mb-4 grid gap-3 sm:grid-cols-5 sm:items-end" role="search">
            <div class="sm:col-span-2">
                <x-ui.input name="filter[search]" id="filter_search" :label="__('Cari nama / NIK')" :value="$filters['search'] ?? ''" />
            </div>
            @include('employees.partials.select', ['name' => 'filter[org_unit]', 'errorKey' => 'filter.org_unit', 'label' => __('Unit'), 'value' => $filters['org_unit'] ?? '',
                'placeholder' => __('Semua unit'), 'options' => $orgUnits->pluck('name', 'code')->all()])
            @include('employees.partials.select', ['name' => 'filter[bod_level]', 'errorKey' => 'filter.bod_level', 'label' => __('Level'), 'value' => $filters['bod_level'] ?? '',
                'placeholder' => __('Semua level'), 'options' => collect(\App\Domain\Organization\Enums\BodLevel::cases())->mapWithKeys(fn ($l) => [$l->value => $l->label()])->all()])
            @include('employees.partials.select', ['name' => 'filter[status]', 'errorKey' => 'filter.status', 'label' => __('Status'), 'value' => $filters['status'] ?? '',
                'placeholder' => __('Semua status'), 'options' => ['ACTIVE' => __('Aktif'), 'INACTIVE' => __('Nonaktif'), 'TERMINATED' => __('Berhenti')]])
            <div class="sm:col-span-5"><x-ui.button size="sm">{{ __('Terapkan filter') }}</x-ui.button></div>
        </form>

        @include('employees.partials.list')
    </x-ui.card>
</x-layouts.app>
