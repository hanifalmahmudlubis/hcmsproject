<x-layouts.app :title="__('Kode Pemulihan')">
    <x-ui.page-header :title="__('Kode Pemulihan')" />
    <x-ui.alert type="warning">{{ __('Simpan kode berikut di tempat aman. Kode hanya ditampilkan sekali dan masing-masing hanya berlaku satu kali.') }}</x-ui.alert>
    <x-ui.card class="mt-4">
        <ul class="grid gap-2 font-mono sm:grid-cols-2">
            @foreach ($codes as $code)<li>{{ $code }}</li>@endforeach
        </ul>
        <div class="mt-4"><x-ui.button :href="route('dashboard')">{{ __('Lanjut ke Beranda') }}</x-ui.button></div>
    </x-ui.card>
</x-layouts.app>
