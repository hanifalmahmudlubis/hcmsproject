<x-layouts.app :title="$title">
    <x-ui.page-header :title="$title" :breadcrumbs="[__('Beranda') => route('dashboard'), $title => null]" />
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <x-ui.card>
        @if ($reviews->isEmpty())
            <x-ui.empty-state :title="__('Belum ada penilaian kinerja')" :description="__('Penilaian muncul setelah HR membuka periode.')" />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <caption class="sr-only">{{ $title }}</caption>
                    <thead class="text-left text-gray-600"><tr>
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('Periode') }}</th>
                        @if ($showEmployee)<th scope="col" class="py-2 pr-4 font-medium">{{ __('Karyawan') }}</th>@endif
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('Status') }}</th>
                        <th scope="col" class="py-2 font-medium">{{ __('Kategori') }}</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($reviews as $r)
                            <tr>
                                <td class="py-2 pr-4"><a href="{{ route('performance.reviews.show', $r) }}" class="font-medium text-primary-600 hover:underline">{{ $r->period->name }}</a></td>
                                @if ($showEmployee)<td class="py-2 pr-4">{{ $r->employee->full_name }}</td>@endif
                                <td class="py-2 pr-4"><x-ui.badge :color="$r->status->value === 'FINAL' ? 'success' : 'info'">{{ __(['TARGET_SETTING'=>'Penetapan Target','SELF_ASSESSMENT'=>'Self-assessment','MANAGER_ASSESSMENT'=>'Penilaian Atasan','CALIBRATION'=>'Kalibrasi','FINAL'=>'Final'][$r->status->value]) }}</x-ui.badge></td>
                                <td class="py-2">{{ $r->status->value === 'FINAL' ? $r->category?->value : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $reviews->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
