<x-layouts.app :title="__('Sertifikasi Saya')">
    <x-ui.page-header :title="__('Sertifikasi Saya')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pelatihan') => route('trainings.index'), __('Sertifikasi') => null]" />
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            @if ($certifications->isEmpty())
                <x-ui.empty-state :title="__('Belum ada sertifikasi')" />
            @else
                <ul class="divide-y divide-gray-100 text-sm">
                    @foreach ($certifications as $c)
                        <li class="py-3"><span class="font-medium text-gray-900">{{ $c->name }}</span>
                            <span class="block text-gray-600">{{ $c->issuer }} · {{ __('Kedaluwarsa') }}: {{ $c->expires_at?->toDateString() ?? '—' }}</span>
                            @if ($c->document_id)<a class="text-primary-600 hover:underline" href="{{ route('certifications.file', $c) }}">{{ __('Unduh berkas') }}</a>@endif</li>
                    @endforeach
                </ul>
                <div class="mt-4">{{ $certifications->links() }}</div>
            @endif
        </x-ui.card>
        <x-ui.card :title="__('Tambah sertifikasi')">
            <form method="POST" action="{{ route('certifications.store') }}" enctype="multipart/form-data" class="grid gap-3" x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                <x-ui.input name="name" :label="__('Nama sertifikasi')" required />
                <x-ui.input name="issuer" :label="__('Penerbit')" />
                <x-ui.input name="number" :label="__('Nomor')" />
                <x-ui.input type="date" name="issued_at" :label="__('Tanggal terbit')" />
                <x-ui.input type="date" name="expires_at" :label="__('Tanggal kedaluwarsa')" />
                <div><label for="file" class="block text-sm font-medium text-gray-900">{{ __('Berkas (PDF/JPG/PNG, maks 5 MB)') }} *</label>
                    <input id="file" name="file" type="file" accept="application/pdf,image/jpeg,image/png" required class="mt-1 block w-full text-sm">
                    @error('file')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror</div>
                <div><x-ui.button x-bind:disabled="busy">{{ __('Simpan') }}</x-ui.button></div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
