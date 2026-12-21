@php $months = collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => \Carbon\Carbon::create(2000, $m)->locale('id')->translatedFormat('F')])->all(); @endphp
<x-layouts.app :title="__('Periode & Run Payroll')">
    <x-ui.page-header :title="__('Periode & Run Payroll')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Periode & Run Payroll') => null]" />
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('Daftar periode')" class="lg:col-span-2">
            @if ($periods->isEmpty())
                <x-ui.empty-state :title="__('Belum ada periode payroll')" :description="__('Buat periode lalu run untuk mulai menghitung gaji.')" />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <caption class="sr-only">{{ __('Daftar periode payroll') }}</caption>
                        <thead class="text-left text-gray-600">
                            <tr>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Periode') }}</th>
                                <th scope="col" class="py-2 pr-4 font-medium">{{ __('Cut-off') }}</th>
                                <th scope="col" class="py-2 font-medium">{{ __('Run') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($periods as $p)
                                <tr>
                                    <td class="py-2 pr-4 font-medium text-gray-900">{{ $months[$p->month] }} {{ $p->year }}</td>
                                    <td class="py-2 pr-4 tabular-nums text-gray-600">{{ $p->cutoff_start->format('d/m') }}–{{ $p->cutoff_end->format('d/m') }}</td>
                                    <td class="py-2">
                                        <ul class="flex flex-wrap gap-2">
                                            @forelse ($p->runs as $r)
                                                <li>
                                                    <a href="{{ route('payroll.runs.show', $r) }}" class="inline-flex items-center gap-2 rounded-md border border-gray-200 px-2 py-1 hover:bg-gray-50">
                                                        <span class="text-xs font-medium text-gray-900">{{ $r->type->value }}</span>
                                                        <x-ui.badge :status="$r->status->value" />
                                                    </a>
                                                </li>
                                            @empty
                                                <li class="text-gray-600">{{ __('Belum ada run') }}</li>
                                            @endforelse
                                        </ul>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $periods->links() }}</div>
            @endif
        </x-ui.card>

        @can('payroll.manage')
            <div class="grid content-start gap-6">
                <x-ui.card :title="__('Buat periode')">
                    <form method="POST" action="{{ route('payroll.periods.store') }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
                        @csrf
                        @include('employees.partials.select', ['name' => 'month', 'label' => __('Bulan'), 'options' => $months, 'value' => $now->month, 'required' => true])
                        <x-ui.input type="number" name="year" :label="__('Tahun')" :value="$now->year" min="2000" max="2100" required />
                        <x-ui.button x-bind:disabled="busy">{{ __('Buat periode') }}</x-ui.button>
                    </form>
                </x-ui.card>

                <x-ui.card :title="__('Buat run')">
                    @if ($periodOptions->isEmpty())
                        <p class="text-sm text-gray-600">{{ __('Buat periode terlebih dahulu.') }}</p>
                    @else
                        <form method="POST" action="{{ route('payroll.runs.store') }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
                            @csrf
                            @include('employees.partials.select', ['name' => 'period_id', 'label' => __('Periode'), 'required' => true,
                                'options' => $periodOptions->mapWithKeys(fn ($p) => [$p->public_id => $months[$p->month].' '.$p->year])->all()])
                            @include('employees.partials.select', ['name' => 'type', 'label' => __('Jenis run'), 'value' => 'REGULAR',
                                'options' => ['REGULAR' => __('Reguler'), 'THR' => __('THR'), 'OFFCYCLE' => __('Di luar siklus')]])
                            <x-ui.button x-bind:disabled="busy">{{ __('Buat run') }}</x-ui.button>
                        </form>
                    @endif
                </x-ui.card>
            </div>
        @endcan
    </div>
</x-layouts.app>
