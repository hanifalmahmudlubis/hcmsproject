<x-layouts.app :title="__('Detail Permintaan Tenaga Kerja')">
    <x-ui.page-header :title="__('Detail Permintaan Tenaga Kerja')" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Permintaan Tenaga Kerja') => route('job-requisitions.index'), __('Detail') => null]" />
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <div class="grid gap-6">
        <x-ui.card :title="__('Ringkasan')">
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="text-gray-600">{{ __('Unit') }}</dt><dd class="font-medium text-gray-900">{{ $requisition->orgUnit->name }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Status') }}</dt><dd><x-ui.badge :status="$requisition->status->value" /></dd></div>
                <div><dt class="text-gray-600">{{ __('Jabatan') }}</dt><dd class="text-gray-900">{{ $requisition->position?->name ?? '—' }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Jumlah') }}</dt><dd class="text-gray-900">{{ $requisition->quantity }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Pemohon') }}</dt><dd class="text-gray-900">{{ $requisition->requestedBy?->name }}</dd></div>
                <div><dt class="text-gray-600">{{ __('Menunggu') }}</dt><dd class="text-gray-900">{{ $requisition->approvalRequest?->currentApprover?->name ?? ($requisition->approvalRequest?->current_role ?? '—') }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-gray-600">{{ __('Alasan') }}</dt><dd class="whitespace-pre-line text-gray-900">{{ $requisition->reason ?? '—' }}</dd></div>
            </dl>
        </x-ui.card>
        @include('approvals.partials.history', ['approval' => $requisition->approvalRequest])
    </div>
</x-layouts.app>
