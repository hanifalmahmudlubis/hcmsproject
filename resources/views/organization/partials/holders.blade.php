{{-- Pemegang jabatan aktif: $holders (EmployeeAssignment[]) --}}
@forelse ($holders as $assignment)
    <span class="inline-flex items-center gap-1">
        <span>{{ $assignment->employee->full_name }}</span>
        <x-ui.badge :color="$assignment->type->value === 'DEFINITIF' ? 'success' : 'warning'">{{ $assignment->type->value }}</x-ui.badge>
    </span>
@empty
    <x-ui.badge color="gray">{{ __('Kosong') }}</x-ui.badge>
@endforelse
