<x-layouts.guest :title="$posting->title">
    <x-ui.card :title="$posting->title">
        @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
        <p class="mb-4 whitespace-pre-line text-sm text-gray-700">{{ $posting->description }}</p>
        <form method="POST" action="{{ route('careers.apply', $posting) }}" enctype="multipart/form-data" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
            @csrf
            <input type="hidden" name="form_token" value="{{ $token }}">
            {{-- Honeypot: disembunyikan dari pengguna; bot yang mengisi akan ditolak. --}}
            <div class="hidden" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
            @error('form_token')<p class="text-sm text-danger-600">{{ $message }}</p>@enderror
            @error('website')<p class="text-sm text-danger-600">{{ $message }}</p>@enderror
            <x-ui.input name="name" :label="__('Nama lengkap')" required />
            <x-ui.input type="email" name="email" :label="__('Email')" required />
            <x-ui.input type="tel" name="phone" :label="__('Telepon')" />
            <div>
                <label for="cv" class="block text-sm font-medium text-gray-900">{{ __('CV (PDF, maks 5 MB)') }} <span class="text-danger-600" aria-hidden="true">*</span></label>
                <input id="cv" name="cv" type="file" accept="application/pdf" required class="mt-1 block w-full text-sm">
                @error('cv')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="flex items-start gap-2 text-sm text-gray-900"><input type="checkbox" name="consent" value="1" required class="mt-0.5 size-4 rounded border-gray-300">
                    <span>{{ __('Saya menyetujui pemrosesan data pribadi saya untuk keperluan rekrutmen sesuai UU Pelindungan Data Pribadi.') }}</span></label>
                @error('consent')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
            </div>
            <div class="flex gap-2"><x-ui.button x-bind:disabled="busy">{{ __('Kirim Lamaran') }}</x-ui.button><x-ui.button variant="secondary" :href="route('careers.index')">{{ __('Kembali') }}</x-ui.button></div>
        </form>
    </x-ui.card>
</x-layouts.guest>
