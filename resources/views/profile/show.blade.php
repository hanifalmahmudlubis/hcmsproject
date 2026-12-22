<x-layouts.app :title="__('Profil Saya')">
    <x-ui.page-header :title="__('Profil Saya')" />
    <x-ui.card>
        <x-ui.avatar :name="$user->name" class="mb-5 size-16 text-xl" />
        <dl class="grid gap-4 sm:grid-cols-3">
            <div><dt class="text-sm text-gray-600">{{ __('Nama') }}</dt><dd class="font-medium">{{ $user->name }}</dd></div>
            <div><dt class="text-sm text-gray-600">{{ __('Email') }}</dt><dd class="font-medium">{{ $user->email }}</dd></div>
            <div><dt class="text-sm text-gray-600">{{ __('Peran') }}</dt><dd class="font-medium">{{ $user->getRoleNames()->implode(', ') }}</dd></div>
        </dl>
    </x-ui.card>

    @php($twoFactor = app(\App\Domain\System\Actions\TwoFactorAuth::class))
    <x-ui.card :title="__('Verifikasi 2 Langkah (2FA)')" class="mt-6">
        @if ($twoFactor->enabled($user))
            <p class="text-sm text-gray-900"><x-ui.badge color="success">{{ __('Aktif') }}</x-ui.badge></p>
            @if ($twoFactor->required($user))
                <p class="mt-2 text-sm text-gray-600">{{ __('2FA wajib untuk peran Anda dan tidak dapat dinonaktifkan.') }}</p>
            @else
                <form method="POST" action="{{ route('two-factor.destroy') }}" class="mt-4 max-w-xs space-y-3">
                    @csrf @method('DELETE')
                    <x-ui.input name="password" type="password" :label="__('Password')" autocomplete="current-password" required />
                    <x-ui.button variant="danger">{{ __('Nonaktifkan 2FA') }}</x-ui.button>
                </form>
            @endif
        @else
            <p class="text-sm text-gray-900"><x-ui.badge color="gray">{{ __('Nonaktif') }}</x-ui.badge></p>
            <div class="mt-4"><x-ui.button :href="route('two-factor.setup')">{{ __('Aktifkan 2FA') }}</x-ui.button></div>
        @endif
    </x-ui.card>
</x-layouts.app>
