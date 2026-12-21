<x-layouts.app :title="$user->name">
    <x-ui.page-header :title="$user->name" :description="$user->email"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('User & Role') => route('settings.users.index'), $user->name => null]" />

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card :title="__('Role')">
            <form method="POST" action="{{ route('settings.users.roles.update', $user) }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf @method('PUT')
                <fieldset>
                    <legend class="text-sm text-gray-600">{{ __('Role "employee" selalu dimiliki semua user.') }}</legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        @foreach ($roles as $role)
                            <label class="flex items-center gap-2 text-sm text-gray-900">
                                <input type="checkbox" name="roles[]" value="{{ $role }}" @checked(in_array($role, old('roles', $user->roles->pluck('name')->all()), true)) class="size-4 rounded border-gray-300">
                                <span>{{ $role }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('roles')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                    @error('roles.*')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </fieldset>
                <div><x-ui.button x-bind:disabled="busy">{{ __('Simpan role') }}</x-ui.button></div>
            </form>
        </x-ui.card>

        <x-ui.card :title="__('Status akun')">
            <p class="text-sm text-gray-900">
                {{ __('Karyawan terhubung') }}: {{ $user->employee?->full_name ?? '—' }}<br>
                {{ __('Status') }}: <x-ui.badge :color="$user->is_active ? 'success' : 'gray'">{{ $user->is_active ? __('Aktif') : __('Nonaktif') }}</x-ui.badge>
            </p>
            <form method="POST" action="{{ route('settings.users.status.update', $user) }}" class="mt-4" x-data="{ busy: false }" x-on:submit="busy = true">
                @csrf @method('PATCH')
                <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                <x-ui.button :variant="$user->is_active ? 'danger' : 'primary'" x-bind:disabled="busy">
                    {{ $user->is_active ? __('Nonaktifkan') : __('Aktifkan') }}
                </x-ui.button>
                @error('is_active')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                @if ($user->is_active)<p class="mt-2 text-sm text-gray-600">{{ __('Menonaktifkan mencabut semua sesi web dan token API user ini.') }}</p>@endif
            </form>
        </x-ui.card>

        @if ($user->two_factor_confirmed_at && ! $user->is(auth()->user()))
            <x-ui.card :title="__('Verifikasi 2 Langkah')">
                <p class="text-sm text-gray-600">{{ __('Reset bila user kehilangan perangkat autentikator. User wajib enrol ulang saat login berikutnya.') }}</p>
                <form method="POST" action="{{ route('settings.users.two-factor.reset', $user) }}" class="mt-4" onsubmit="return confirm('{{ __('Reset 2FA user ini?') }}')">
                    @csrf
                    <x-ui.button variant="danger">{{ __('Reset 2FA') }}</x-ui.button>
                    @error('two_factor')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </form>
            </x-ui.card>
        @endif
    </div>
</x-layouts.app>
