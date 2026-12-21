<x-layouts.app :title="__('Lamaran')">
    <x-ui.page-header :title="__('Lamaran')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Lowongan') => route('job-postings.index'), __('Lamaran') => null]" />
    <x-ui.card>
        @if ($applications->isEmpty())
            <x-ui.empty-state :title="__('Belum ada lamaran')" />
        @else
            <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">{{ __('Daftar lamaran') }}</caption>
                <thead class="text-left text-gray-600"><tr>
                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Kandidat') }}</th><th scope="col" class="py-2 pr-4 font-medium">{{ __('Lowongan') }}</th>
                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Tahap') }}</th><th scope="col" class="py-2 font-medium">{{ __('Status') }}</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                @foreach ($applications as $a)
                    <tr><td class="py-2 pr-4"><a href="{{ route('applications.show', $a) }}" class="font-medium text-primary-600 hover:underline">{{ $a->candidate->name }}</a></td>
                        <td class="py-2 pr-4">{{ $a->posting->title }}</td><td class="py-2 pr-4">{{ $a->stage->value }}</td><td class="py-2"><x-ui.badge :status="$a->status->value" /></td></tr>
                @endforeach
                </tbody></table></div>
            <div class="mt-4">{{ $applications->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
