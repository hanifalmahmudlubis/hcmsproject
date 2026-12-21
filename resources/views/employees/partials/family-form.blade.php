{{-- $member (FamilyMember|null), $action, $idPrefix (id unik per form) --}}
<form method="POST" action="{{ $action }}" class="mt-2 grid gap-3 sm:grid-cols-3 sm:items-end" x-data="{ busy: false }" x-on:submit="busy = true">
    @csrf
    @if ($member) @method('PATCH') @endif
    @include('employees.partials.select', ['name' => 'relation', 'id' => $idPrefix.'relation', 'label' => __('Hubungan'), 'required' => true, 'value' => $member?->relation->value,
        'options' => ['SPOUSE' => __('Pasangan'), 'CHILD' => __('Anak')]])
    <x-ui.input name="name" :id="$idPrefix.'name'" :label="__('Nama')" :value="$member?->name" required />
    <x-ui.input name="birth_date" :id="$idPrefix.'birth_date'" type="date" :label="__('Tanggal lahir')" :value="$member?->birth_date?->toDateString()" />
    @include('employees.partials.select', ['name' => 'education_level', 'id' => $idPrefix.'education_level', 'label' => __('Jenjang sekolah'), 'value' => $member?->education_level?->value,
        'placeholder' => '—', 'options' => collect(\App\Domain\Employee\Enums\EducationLevel::cases())->mapWithKeys(fn ($l) => [$l->value => $l->value])->all()])
    <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_dependent" value="0">
        <input type="checkbox" name="is_dependent" value="1" class="size-4" @checked($member?->is_dependent ?? true)> {{ __('Tanggungan') }}</label>
    <x-ui.button x-bind:disabled="busy">{{ __('Simpan') }}</x-ui.button>
</form>
