@php $tz = \App\Domain\Attendance\Models\Attendance::timezoneFor($overtime->employee); @endphp
<x-layouts.app :title="__('Detail Pengajuan Lembur')">
    <x-ui.page-header :title="__('Detail Pengajuan Lembur')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengajuan Lembur') => route('overtime-requests.index'), __('Detail') => null]" />

    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="grid gap-6 lg:col-span-2">
            <x-ui.card :title="__('Ringkasan')">
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-gray-600">{{ __('Karyawan') }}</dt><dd class="font-medium text-gray-900">{{ $overtime->employee->full_name }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Status') }}</dt><dd><x-ui.badge :status="$overtime->approvalRequest?->status->value ?? $overtime->status->value" /></dd></div>
                    <div><dt class="text-gray-600">{{ __('Tanggal') }}</dt><dd class="text-gray-900">{{ $overtime->date->locale('id')->translatedFormat('d M Y') }}@if ($overtime->is_holiday) ({{ __('hari libur') }})@endif</dd></div>
                    <div><dt class="text-gray-600">{{ __('Rencana jam') }}</dt><dd class="text-gray-900 tabular-nums">{{ $overtime->planned_start->setTimezone($tz)->format('H:i') }}–{{ $overtime->planned_end->setTimezone($tz)->format('H:i') }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Aktual') }}</dt><dd class="text-gray-900">{{ $overtime->actual_minutes === null ? '—' : intdiv($overtime->actual_minutes, 60).' '.__('jam').' '.($overtime->actual_minutes % 60).' '.__('mnt') }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Menunggu') }}</dt><dd class="text-gray-900">{{ $overtime->approvalRequest?->currentApprover?->name ?? ($overtime->approvalRequest?->current_role ?? '—') }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-gray-600">{{ __('Alasan') }}</dt><dd class="whitespace-pre-line text-gray-900">{{ $overtime->reason }}</dd></div>
                </dl>
            </x-ui.card>

            @include('approvals.partials.history', ['approval' => $overtime->approvalRequest])
        </div>

        <div class="grid content-start gap-6">
            @can('cancel', $overtime)
                @include('approvals.partials.cancel-form', ['action' => route('overtime-requests.cancel', $overtime), 'status' => $overtime->approvalRequest?->status->value])
            @endcan
        </div>
    </div>
</x-layouts.app>
