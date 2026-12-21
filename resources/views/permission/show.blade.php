<x-layouts.app :title="__('Detail Pengajuan Izin')">
    <x-ui.page-header :title="__('Detail Pengajuan Izin')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengajuan Izin') => route('permission-requests.index'), __('Detail') => null]" />

    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="grid gap-6 lg:col-span-2">
            <x-ui.card :title="__('Ringkasan')">
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-gray-600">{{ __('Karyawan') }}</dt><dd class="font-medium text-gray-900">{{ $permission->employee->full_name }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Status') }}</dt><dd><x-ui.badge :status="$permission->approvalRequest?->status->value ?? $permission->status->value" /></dd></div>
                    <div><dt class="text-gray-600">{{ __('Jenis izin') }}</dt><dd class="text-gray-900">{{ $permission->type->label() }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Tanggal & jam') }}</dt><dd class="text-gray-900">{{ $permission->date->locale('id')->translatedFormat('d M Y') }}, {{ substr($permission->start_time, 0, 5) }}–{{ substr($permission->end_time, 0, 5) }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Tujuan') }}</dt><dd class="text-gray-900">{{ $permission->destination ?? '—' }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Menunggu') }}</dt><dd class="text-gray-900">{{ $permission->approvalRequest?->currentApprover?->name ?? ($permission->approvalRequest?->current_role ?? '—') }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-gray-600">{{ __('Alasan') }}</dt><dd class="whitespace-pre-line text-gray-900">{{ $permission->reason }}</dd></div>
                </dl>
            </x-ui.card>

            @include('approvals.partials.history', ['approval' => $permission->approvalRequest])
        </div>

        <div class="grid content-start gap-6">
            @can('cancel', $permission)
                @include('approvals.partials.cancel-form', ['action' => route('permission-requests.cancel', $permission), 'status' => $permission->approvalRequest?->status->value])
            @endcan
        </div>
    </div>
</x-layouts.app>
