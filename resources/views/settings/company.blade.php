<x-layouts.app :title="__('Perusahaan')">
    <x-ui.page-header :title="__('Perusahaan')" :description="__('Identitas perusahaan yang tampil di aplikasi, slip, dan dokumen.')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengaturan') => null, __('Perusahaan') => null]" />

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('settings.company.update') }}" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
            @csrf @method('PUT')
            <x-ui.input name="name" :label="__('Nama perusahaan')" :value="$company['name']" required maxlength="150" />
            <x-ui.input name="short_name" :label="__('Nama singkat')" :value="$company['short_name']" required maxlength="30" />
            <x-ui.input name="address" :label="__('Alamat')" :value="$company['address']" maxlength="500" />
            <x-ui.input name="npwp" :label="__('NPWP perusahaan')" :value="$company['npwp']" maxlength="30" inputmode="numeric" />
            <x-ui.input name="primary_color" :label="__('Warna utama (hex tanpa #)')" :value="$company['primary_color']" required pattern="[0-9A-Fa-f]{6}"
                :hint="__('Pastikan kontras cukup dengan teks putih (WCAG AA).')" />
            <div><x-ui.button x-bind:disabled="busy">{{ __('Simpan') }}</x-ui.button></div>
        </form>
    </x-ui.card>
</x-layouts.app>
