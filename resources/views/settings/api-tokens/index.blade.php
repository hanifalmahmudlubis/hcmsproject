<x-layouts.app :title="__('Token API')">
    <x-ui.page-header :title="__('Token API')" :description="__('Token integrasi untuk sistem lain. Setiap token memakai akun layanan tersendiri tanpa hak admin.')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengaturan') => null, __('Token API') => null]" />

    @if (session('plain_token'))
        <x-ui.alert type="warning" class="mb-4">
            <p class="font-medium">{{ __('Token baru (hanya ditampilkan sekali):') }}</p>
            <code class="mt-2 block break-all rounded bg-white px-2 py-1 font-mono text-gray-900">{{ session('plain_token') }}</code>
        </x-ui.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card :title="__('Token aktif')">
            @if ($tokens->isEmpty())
                <x-ui.empty-state icon="cog" :title="__('Belum ada token integrasi')" />
            @else
                <ul class="divide-y divide-gray-100">
                    @foreach ($tokens as $service)
                        @php $t = $service->tokens->first(); @endphp
                        <li class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="text-sm">
                                <div class="font-medium text-gray-900">{{ $t?->name ?? $service->name }}</div>
                                <div class="text-gray-600">{{ implode(', ', $t?->abilities ?? []) }}</div>
                                <div class="text-gray-600">
                                    {{ __('Kedaluwarsa') }}: {{ $t?->expires_at?->setTimezone(config('hcms.display_timezone'))->translatedFormat('d M Y') ?? '—' }} ·
                                    {{ __('Terakhir dipakai') }}: {{ $t?->last_used_at?->setTimezone(config('hcms.display_timezone'))->translatedFormat('d M Y H:i') ?? __('belum pernah') }}
                                </div>
                            </div>
                            <form method="POST" action="{{ route('settings.api-tokens.destroy', $service->public_id) }}" x-data="{ busy: false }"
                                x-on:submit="if (! confirm(@js(__('Cabut token ini? Sistem yang memakainya akan langsung ditolak.')))) { $event.preventDefault(); return; } busy = true">
                                @csrf @method('DELETE')
                                <x-ui.button size="sm" variant="danger" x-bind:disabled="busy">{{ __('Cabut') }}<span class="sr-only"> {{ $t?->name }}</span></x-ui.button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-4">{{ $tokens->links() }}</div>
            @endif
        </x-ui.card>

        <x-ui.card :title="__('Buat token')">
            <form method="POST" action="{{ route('settings.api-tokens.store') }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf
                <x-ui.input name="name" :label="__('Nama (sistem tujuan)')" required maxlength="100" />
                <fieldset>
                    <legend class="block text-sm font-medium text-gray-900">{{ __('Hak akses') }} <span class="text-danger-600" aria-hidden="true">*</span></legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        @foreach ($abilities as $ability)
                            <label class="flex items-center gap-2 text-sm text-gray-900">
                                <input type="checkbox" name="abilities[]" value="{{ $ability }}" @checked(in_array($ability, old('abilities', []), true)) class="size-4 rounded border-gray-300">
                                <span class="font-mono">{{ $ability }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('abilities')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                    @error('abilities.*')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </fieldset>
                <x-ui.input name="expires_in_days" type="number" min="1" max="365" :label="__('Masa berlaku (hari)')" :value="$defaultDays" required />
                <div><x-ui.button x-bind:disabled="busy">{{ __('Buat token') }}</x-ui.button></div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
