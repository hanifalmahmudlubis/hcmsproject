<x-layouts.app :title="__('Detail Pengajuan Cuti')">
    <x-ui.page-header :title="__('Detail Pengajuan Cuti')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengajuan Cuti') => route('leave-requests.index'), __('Detail') => null]" />

    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="grid gap-6 lg:col-span-2">
            <x-ui.card :title="__('Ringkasan')">
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-gray-600">{{ __('Karyawan') }}</dt><dd class="font-medium text-gray-900">{{ $leave->employee->full_name }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Status') }}</dt><dd><x-ui.badge :status="$leave->approvalRequest?->status->value ?? $leave->status->value" /></dd></div>
                    <div><dt class="text-gray-600">{{ __('Jenis cuti') }}</dt><dd class="text-gray-900">{{ $leave->leaveType->name }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Hari kerja') }}</dt><dd class="text-gray-900 tabular-nums">{{ $leave->days }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Tanggal') }}</dt><dd class="text-gray-900">{{ $leave->start_date->locale('id')->translatedFormat('d M Y') }} – {{ $leave->end_date->locale('id')->translatedFormat('d M Y') }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Menunggu') }}</dt><dd class="text-gray-900">{{ $leave->approvalRequest?->currentApprover?->name ?? ($leave->approvalRequest?->current_role ?? '—') }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-gray-600">{{ __('Alasan') }}</dt><dd class="whitespace-pre-line text-gray-900">{{ $leave->reason }}</dd></div>
                    @if ($leave->attachment_path)
                        <div><dt class="text-gray-600">{{ __('Lampiran') }}</dt><dd><a href="{{ route('leave-requests.attachment', $leave) }}" class="text-primary-600 hover:underline" target="_blank" rel="noopener">{{ __('Lihat lampiran') }}</a></dd></div>
                    @endif
                </dl>
            </x-ui.card>

            @include('approvals.partials.history', ['approval' => $leave->approvalRequest])
        </div>

        <div class="grid content-start gap-6">
            @can('cancel', $leave)
                @include('approvals.partials.cancel-form', ['action' => route('leave-requests.cancel', $leave), 'status' => $leave->approvalRequest?->status->value])
            @endcan
        </div>
    </div>
</x-layouts.app>
