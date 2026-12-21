{{-- Form unit: $unit (null = buat baru), $units (pilihan induk) --}}
<form method="POST" action="{{ $unit ? route('org-units.update', $unit) : route('org-units.store') }}" class="grid gap-4 sm:grid-cols-2"
    x-data="{ busy: false }" x-on:submit="busy = true">
    @csrf
    @if ($unit) @method('PATCH') @endif
    <x-ui.input name="code" :label="__('Kode')" :value="$unit?->code" required maxlength="30" :hint="__('Huruf, angka, titik, minus, garis bawah.')" />
    <x-ui.input name="name" :label="__('Nama unit')" :value="$unit?->name" required />
    <x-ui.input name="level_name" :label="__('Level')" :value="$unit?->level_name" required list="level-names" :hint="__('Mis. Direktorat, Divisi, Departemen, Bagian, Seksi.')" />
    <datalist id="level-names">@foreach (['Direktorat', 'Divisi', 'Departemen', 'Bagian', 'Seksi'] as $level)<option value="{{ $level }}">@endforeach</datalist>
    @include('organization.partials.select', ['name' => 'parent_code', 'label' => __('Unit induk'), 'placeholder' => __('— Tanpa induk (akar) —'),
        'selected' => $unit?->parent?->code, 'options' => $units->reject(fn ($u) => $u->code === $unit?->code)->mapWithKeys(fn ($u) => [$u->code => "{$u->code} — {$u->name}"])])
    <x-ui.input type="date" name="effective_from" :label="__('Berlaku mulai')" :value="$unit?->effective_from?->toDateString() ?? now(config('hcms.display_timezone'))->toDateString()" required />
    <x-ui.input type="date" name="effective_to" :label="__('Berlaku sampai')" :value="$unit?->effective_to?->toDateString()" :hint="__('Isi untuk menonaktifkan unit. Unit tidak dihapus.')" />
    <div class="sm:col-span-2 flex gap-2">
        <x-ui.button x-bind:disabled="busy">{{ $unit ? __('Simpan perubahan') : __('Tambah unit') }}</x-ui.button>
        @if ($unit)<x-ui.button variant="secondary" :href="route('org-units.index')">{{ __('Batal') }}</x-ui.button>@endif
    </div>
</form>
