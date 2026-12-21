@php
    $tz = config('hcms.display_timezone');
    $dt = fn ($d) => $d?->setTimezone($tz)->format('Y-m-d\TH:i');
    $selUnits = old('audience.units', $announcement?->audience['units'] ?? []);
    $selLevels = array_map('intval', old('audience.bod_levels', $announcement?->audience['bod_levels'] ?? []));
    $title = $announcement ? __('Ubah Pengumuman') : __('Buat Pengumuman');
@endphp
<x-layouts.app :title="$title">
    <x-ui.page-header :title="$title" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Kelola Pengumuman') => route('announcements.manage'), $title => null]" />

    <div class="mx-auto max-w-2xl">
        <x-ui.card>
            <form method="POST" action="{{ $announcement ? route('announcements.update', $announcement) : route('announcements.store') }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                <input type="hidden" name="audience_present" value="1">
                @if ($announcement) @method('PATCH') @endif
                <x-ui.input name="title" :label="__('Judul')" :value="$announcement?->title" required maxlength="200" />
                <div>
                    <label for="body_html" class="block text-sm font-medium text-gray-900">{{ __('Isi') }} <span class="text-danger-600" aria-hidden="true">*</span></label>
                    <textarea id="body_html" name="body_html" rows="8" required @error('body_html') aria-invalid="true" aria-describedby="body_html-error" @else aria-describedby="body_html-hint" @enderror
                        class="mt-1 block w-full rounded-md border px-3 py-2 text-base sm:text-sm shadow-sm focus:outline-2 focus:outline-primary-600 {{ $errors->has('body_html') ? 'border-danger-600' : 'border-gray-300' }}">{{ old('body_html', $announcement?->body_html) }}</textarea>
                    @error('body_html')<p id="body_html-error" class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                    @else<p id="body_html-hint" class="mt-1 text-sm text-gray-600">{{ __('HTML sederhana: p, br, strong, em, ul, ol, li, a, h3, h4, blockquote. Tag lain dibersihkan otomatis.') }}</p>@enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input type="datetime-local" name="publish_at" :label="__('Mulai tayang')" :value="$dt($announcement?->publish_at)" />
                    <x-ui.input type="datetime-local" name="expire_at" :label="__('Berakhir')" :value="$dt($announcement?->expire_at)" />
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_pinned" value="0"><input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $announcement?->is_pinned))> {{ __('Sematkan di atas') }}</label>
                <fieldset>
                    <legend class="text-sm font-medium text-gray-900">{{ __('Target') }}</legend>
                    <p class="text-sm text-gray-600">{{ __('Kosongkan semua pilihan untuk menayangkan ke seluruh karyawan.') }}</p>
                    <div class="mt-2 grid gap-1 sm:grid-cols-2">
                        @foreach ($units as $u)
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="audience[units][]" value="{{ $u->code }}" @checked(in_array($u->code, $selUnits, true))> {{ $u->name }}</label>
                        @endforeach
                    </div>
                    <div class="mt-2 flex flex-wrap gap-3">
                        @foreach (\App\Domain\Organization\Enums\BodLevel::cases() as $l)
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="audience[bod_levels][]" value="{{ $l->value }}" @checked(in_array($l->value, $selLevels, true))> {{ $l->label() }}</label>
                        @endforeach
                    </div>
                    @error('audience.units.*')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </fieldset>
                <div class="flex gap-2">
                    <x-ui.button x-bind:disabled="busy">{{ __('Simpan') }}</x-ui.button>
                    <x-ui.button variant="secondary" :href="route('announcements.manage')">{{ __('Batal') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
