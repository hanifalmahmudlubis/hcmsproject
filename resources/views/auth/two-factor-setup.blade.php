<x-layouts.app :title="__('Aktifkan 2FA')">
    <x-ui.page-header :title="__('Aktifkan Verifikasi 2 Langkah')" />
    <x-ui.card>
        <ol class="list-decimal space-y-2 pl-5 text-sm text-gray-900">
            <li>{{ __('Buka aplikasi autentikator (Google Authenticator, Authy, dll.) dan pilih tambah akun secara manual.') }}</li>
            <li>{{ __('Masukkan kunci rahasia berikut (jenis: berbasis waktu). Kode QR tidak tersedia; Anda juga dapat menempelkan URI otpauth di bawahnya bila aplikasi mendukung.') }}</li>
        </ol>
        <dl class="mt-4 space-y-3">
            <div><dt class="text-sm text-gray-600">{{ __('Kunci rahasia') }}</dt><dd class="break-all font-mono text-base font-medium">{{ $secret }}</dd></div>
            <div><dt class="text-sm text-gray-600">{{ __('URI otpauth') }}</dt><dd class="break-all font-mono text-xs">{{ $uri }}</dd></div>
        </dl>
        <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-6 max-w-xs space-y-4" novalidate>
            @csrf
            <x-ui.input name="code" :label="__('Kode 6 digit')" inputmode="numeric" autocomplete="one-time-code" required />
            <x-ui.button>{{ __('Konfirmasi & aktifkan') }}</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.app>
