@if ($trainings->isEmpty())
    <x-ui.empty-state :title="__('Belum ada pelatihan')" />
@else
    <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 text-sm">
        <caption class="sr-only">{{ __('Daftar pelatihan') }}</caption>
        <thead class="text-left text-gray-600"><tr>
            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Pelatihan') }}</th><th scope="col" class="py-2 pr-4 font-medium">{{ __('Jenis') }}</th>
            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Jadwal') }}</th><th scope="col" class="py-2 pr-4 font-medium">{{ __('Kuota') }}</th><th scope="col" class="py-2 font-medium">{{ __('Biaya') }}</th>
        </tr></thead>
        <tbody class="divide-y divide-gray-100">
        @foreach ($trainings as $t)
            <tr><td class="py-2 pr-4"><a href="{{ route('trainings.show', $t) }}" class="font-medium text-primary-600 hover:underline">{{ $t->title }}</a></td>
                <td class="py-2 pr-4">{{ $t->type->value === 'INTERNAL' ? __('Internal') : __('Eksternal') }}</td>
                <td class="py-2 pr-4 whitespace-nowrap">{{ $t->start_date->toDateString() }} – {{ $t->end_date->toDateString() }}</td>
                <td class="py-2 pr-4 tabular-nums">{{ $t->active_participants_count }}/{{ $t->quota ?? '∞' }}</td>
                <td class="py-2 tabular-nums">Rp {{ number_format($t->cost, 0, ',', '.') }}</td></tr>
        @endforeach
        </tbody></table></div>
    <div class="mt-4">{{ $trainings->links() }}</div>
@endif
