{{-- Form jabatan: $position (null = buat baru), $units, $allPositions, $grades --}}
@php
    $levels = collect(\App\Domain\Organization\Enums\BodLevel::cases())->mapWithKeys(fn ($l) => [$l->value => $l->label()]);
    $bool = fn ($v) => $v === null ? null : ($v ? '1' : '0');
@endphp
<form method="POST" action="{{ $position ? route('positions.update', $position) : route('positions.store') }}" class="grid gap-4 sm:grid-cols-2"
    x-data="{ busy: false }" x-on:submit="busy = true">
    @csrf
    @if ($position) @method('PATCH') @endif
    <x-ui.input name="code" :label="__('Kode')" :value="$position?->code" required maxlength="30" />
    <x-ui.input name="name" :label="__('Nama jabatan')" :value="$position?->name" required />
    @include('organization.partials.select', ['name' => 'org_unit_code', 'label' => __('Unit'), 'required' => true, 'placeholder' => __('— Pilih unit —'),
        'selected' => $position?->orgUnit?->code, 'options' => $units->mapWithKeys(fn ($u) => [$u->code => "{$u->code} — {$u->name}"])])
    @include('organization.partials.select', ['name' => 'parent_position_code', 'label' => __('Jabatan atasan'), 'placeholder' => __('— Tanpa atasan (puncak) —'),
        'selected' => $position?->parentPosition?->code, 'options' => $allPositions->reject(fn ($p) => $p->code === $position?->code)->mapWithKeys(fn ($p) => [$p->code => "{$p->code} — {$p->name}"])])
    @include('organization.partials.select', ['name' => 'bod_level', 'label' => __('Level BOD'), 'placeholder' => __('Non-struktural'),
        'selected' => $position?->bod_level?->value, 'options' => $levels])
    @include('organization.partials.select', ['name' => 'grade_code', 'label' => __('Grade'), 'placeholder' => __('— Tanpa grade —'),
        'selected' => $position?->grade?->code, 'options' => $grades->mapWithKeys(fn ($g) => [$g->code => "{$g->code} — {$g->name}"])])
    @include('organization.partials.select', ['name' => 'is_structural', 'label' => __('Struktural'), 'placeholder' => __('Default (ya bila ada level BOD)'),
        'selected' => $bool($position?->is_structural), 'options' => ['1' => __('Ya'), '0' => __('Tidak')]])
    @include('organization.partials.select', ['name' => 'overtime_eligible', 'label' => __('Berhak upah lembur'), 'placeholder' => __('Default sesuai level (BOD s/d BOD-3 tidak)'),
        'selected' => $bool($position?->overtime_eligible), 'options' => ['1' => __('Ya'), '0' => __('Tidak')]])
    <div class="sm:col-span-2 flex gap-2">
        <x-ui.button x-bind:disabled="busy">{{ $position ? __('Simpan perubahan') : __('Tambah jabatan') }}</x-ui.button>
        @if ($position)<x-ui.button variant="secondary" :href="route('positions.index')">{{ __('Batal') }}</x-ui.button>@endif
    </div>
</form>
