<x-layouts.guest :title="__('Verifikasi 2 Langkah')">
    <x-ui.card>
        <h1 class="mb-2 text-xl font-semibold">{{ __('Verifikasi 2 Langkah') }}</h1>
        <p class="mb-4 text-sm text-gray-600">{{ __('Masukkan kode 6 digit dari aplikasi autentikator Anda, atau salah satu kode pemulihan.') }}</p>
        <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-4" novalidate>
            @csrf
            <x-ui.input name="code" :label="__('Kode autentikator')" inputmode="numeric" autocomplete="one-time-code" autofocus />
            <x-ui.input name="recovery_code" :label="__('Atau kode pemulihan')" autocomplete="off" />
            <x-ui.button class="w-full">{{ __('Verifikasi') }}</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.guest>
