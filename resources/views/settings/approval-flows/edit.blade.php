@php
    $initial = old('steps', $flow->steps->map(fn ($s) => [
        'sequence' => $s->sequence,
        'name' => $s->name,
        'approver_type' => $s->approver_type->value,
        'approver_value' => $s->approver_type->value === 'USER' ? ($userPublicIds[(int) $s->approver_value] ?? '') : $s->approver_value,
        'condition' => $s->condition ? json_encode($s->condition) : '',
        'sla_hours' => $s->sla_hours,
    ])->values()->all());
    $initial = collect($initial)->map(fn ($s) => [...$s, 'condition' => is_array($s['condition'] ?? null) ? json_encode($s['condition']) : ($s['condition'] ?? '')])->values();
    $types = collect(\App\Domain\Approval\Enums\ApproverType::cases())->pluck('value');
@endphp
<x-layouts.app :title="__('Ubah Alur Approval')">
    <x-ui.page-header :title="__('Alur Approval: :type', ['type' => $flow->request_type->label()])"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Alur Approval') => route('settings.approval-flows.index'), $flow->request_type->label() => null]" />

    @if ($errors->any())
        <x-ui.alert type="danger" class="mb-4">{{ __('Periksa kembali isian step yang ditandai.') }}</x-ui.alert>
    @endif

    <x-ui.card>
        <form method="POST" action="{{ route('settings.approval-flows.update', $flow->request_type->value) }}" class="grid gap-4"
            x-data="{ busy: false, errors: @js($errors->getMessages()), steps: @js($initial),
                add() { const max = this.steps.reduce((m, s) => Math.max(m, Number(s.sequence) || 0), 0); this.steps.push({ sequence: max + 1, name: '', approver_type: 'DIRECT_SUPERIOR', approver_value: '', condition: '', sla_hours: '' }) },
                err(i, f) { return (this.errors['steps.' + i + '.' + f] || [])[0] } }"
            x-on:submit="busy = true">
            @csrf @method('PUT')
            <x-ui.input name="name" :label="__('Nama flow')" :value="$flow->name" required />
            @error('steps')<p class="text-sm text-danger-600">{{ $message }}</p>@enderror

            <template x-for="(step, i) in steps" :key="i">
                <fieldset class="grid gap-3 rounded-md border border-gray-200 p-4 sm:grid-cols-6">
                    <legend class="px-1 text-sm font-medium text-gray-900" x-text="'{{ __('Step') }} ' + (i + 1)"></legend>
                    <label class="text-sm sm:col-span-1">{{ __('Urutan') }}
                        <input type="number" min="1" max="999" required x-model="step.sequence" x-bind:name="`steps[${i}][sequence]`" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-base sm:text-sm">
                    </label>
                    <label class="text-sm sm:col-span-2">{{ __('Nama step') }}
                        <input type="text" required maxlength="255" x-model="step.name" x-bind:name="`steps[${i}][name]`" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-base sm:text-sm">
                    </label>
                    <label class="text-sm sm:col-span-2">{{ __('Tipe approver') }}
                        <select x-model="step.approver_type" x-bind:name="`steps[${i}][approver_type]`" class="mt-1 block w-full rounded-md border border-gray-300 bg-white min-h-11 px-3 py-2 text-base sm:min-h-10 sm:text-sm">
                            @foreach ($types as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach
                        </select>
                    </label>
                    <label class="text-sm sm:col-span-1">{{ __('SLA (jam)') }}
                        <input type="number" min="1" max="720" x-model="step.sla_hours" x-bind:name="`steps[${i}][sla_hours]`" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-base sm:text-sm">
                    </label>
                    <label class="text-sm sm:col-span-2">{{ __('Nilai approver') }}
                        <input type="text" maxlength="50" x-model="step.approver_value" x-bind:name="`steps[${i}][approver_value]`" x-bind:disabled="step.approver_type === 'DIRECT_SUPERIOR'"
                            list="approver-roles" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-base sm:text-sm">
                        <span class="mt-1 block text-xs text-gray-600">{{ __('Level BOD (0–4) / nama role / ID publik user') }}</span>
                    </label>
                    <label class="text-sm sm:col-span-4">{{ __('Kondisi (JSON, opsional)') }}
                        <textarea rows="2" x-model="step.condition" x-bind:name="`steps[${i}][condition]`" placeholder='{"field":"days","op":">","value":5}'
                            class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 font-mono text-base sm:text-sm"></textarea>
                        <span class="mt-1 block text-xs text-gray-600">{{ __('Operator: > >= < <= == in; gabungan {"any":[…]} / {"all":[…]}') }}</span>
                    </label>
                    <div class="sm:col-span-6 text-sm text-danger-600" role="alert" x-show="['sequence','name','approver_type','approver_value','condition','sla_hours'].some(f => err(i, f))">
                        <template x-for="f in ['sequence','name','approver_type','approver_value','condition','sla_hours']"><p x-show="err(i, f)" x-text="err(i, f)"></p></template>
                    </div>
                    <div class="sm:col-span-6">
                        <x-ui.button type="button" size="sm" variant="ghost" x-on:click="steps.splice(i, 1)" x-bind:disabled="steps.length === 1">{{ __('Hapus step') }}</x-ui.button>
                    </div>
                </fieldset>
            </template>
            <datalist id="approver-roles">@foreach ($roles as $role)<option value="{{ $role }}">@endforeach</datalist>

            <div class="flex flex-wrap gap-2">
                <x-ui.button type="button" variant="secondary" x-on:click="add()">{{ __('Tambah step') }}</x-ui.button>
                <x-ui.button x-bind:disabled="busy">{{ __('Simpan alur') }}</x-ui.button>
                <x-ui.button variant="ghost" :href="route('settings.approval-flows.index')">{{ __('Batal') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.app>
