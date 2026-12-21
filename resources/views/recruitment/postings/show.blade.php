<x-layouts.app :title="$posting->title">
    <x-ui.page-header :title="$posting->title" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Lowongan') => route('job-postings.index'), __('Detail') => null]" />
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('Ringkasan')" class="lg:col-span-2">
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="text-gray-600">{{ __('Unit') }}</dt><dd class="text-gray-900">{{ $posting->requisition?->orgUnit?->name ?? '—' }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Tampil publik') }}</dt><dd class="text-gray-900">{{ $posting->is_public ? __('Ya') : __('Internal') }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Buka') }}</dt><dd class="text-gray-900">{{ $posting->open_date->toDateString() }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Tutup') }}</dt><dd class="text-gray-900">{{ $posting->close_date?->toDateString() ?? '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-gray-600">{{ __('Deskripsi') }}</dt><dd class="whitespace-pre-line text-gray-900">{{ $posting->description }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Pelamar') }}</dt><dd class="text-gray-900"><a class="text-primary-600 hover:underline" href="{{ route('applications.index') }}">{{ $posting->applications_count }}</a></dd></div>
            </dl>
        </x-ui.card>
        <x-ui.card :title="__('Buka / tutup lowongan')">
            <form method="POST" action="{{ route('job-postings.update', $posting) }}" class="grid gap-3">
                @csrf @method('PATCH')
                <x-ui.input type="date" name="close_date" :label="__('Tanggal tutup (kosong = terbuka)')" :value="$posting->close_date?->toDateString()" />
                <div class="flex gap-2">
                    <x-ui.button>{{ __('Simpan') }}</x-ui.button>
                </div>
            </form>
            <form method="POST" action="{{ route('job-postings.update', $posting) }}" class="mt-3">
                @csrf @method('PATCH')
                <input type="hidden" name="close_date" value="{{ now(config('hcms.display_timezone'))->toDateString() }}">
                <x-ui.button variant="danger">{{ __('Tutup hari ini') }}</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
