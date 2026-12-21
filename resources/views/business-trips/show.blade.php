@php
    $rp = fn (?int $n) => $n === null ? '—' : 'Rp '.number_format($n, 0, ',', '.');
    $labels = ['PER_DIEM' => __('Uang harian'), 'TRANSPORT' => __('Transport'), 'ACCOMMODATION' => __('Akomodasi'), 'OTHER' => __('Lain-lain')];
    $settlement = $trip->realized_amount === null ? null : $trip->realized_amount - $trip->advance_amount;
    $isOwner = auth()->user()->employee?->id === $trip->requester_id;
    $ended = $trip->return_date->lessThanOrEqualTo(today(config('hcms.display_timezone')));
@endphp
<x-layouts.app :title="__('Detail Perjalanan Dinas')">
    <x-ui.page-header :title="__('Detail Perjalanan Dinas')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Perjalanan Dinas') => route('business-trips.index'), __('Detail') => null]" />

    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->has('submit') || $errors->has('realization'))<x-ui.alert type="danger" class="mb-4">{{ $errors->first('submit') ?: $errors->first('realization') }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="grid gap-6 lg:col-span-2">
            <x-ui.card :title="__('Ringkasan')">
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-gray-600">{{ __('Pemohon') }}</dt><dd class="font-medium text-gray-900">{{ $trip->employee->full_name }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Status') }}</dt><dd>@include('business-trips.partials.status', ['status' => $trip->status->value])</dd></div>
                    <div><dt class="text-gray-600">{{ __('Tujuan') }}</dt><dd class="text-gray-900">{{ $trip->destination }}@if ($trip->is_overseas) ({{ __('luar negeri') }})@endif</dd></div>
                    <div><dt class="text-gray-600">{{ __('Tanggal') }}</dt><dd class="text-gray-900">{{ $trip->depart_date->locale('id')->translatedFormat('d M Y') }} – {{ $trip->return_date->locale('id')->translatedFormat('d M Y') }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Menunggu') }}</dt><dd class="text-gray-900">{{ $trip->approvalRequest?->currentApprover?->name ?? ($trip->approvalRequest?->current_role ?? '—') }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Peserta') }}</dt><dd class="text-gray-900">{{ $trip->participants->pluck('full_name')->join(', ') }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-gray-600">{{ __('Maksud') }}</dt><dd class="whitespace-pre-line text-gray-900">{{ $trip->purpose }}</dd></div>
                </dl>
            </x-ui.card>

            <x-ui.card :title="__('Anggaran & realisasi')">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="text-left text-gray-600"><tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Biaya') }}</th>
                            <th scope="col" class="py-2 pr-4 text-right font-medium">{{ __('Rencana') }}</th>
                            <th scope="col" class="py-2 pr-4 text-right font-medium">{{ __('Realisasi') }}</th>
                            <th scope="col" class="py-2 font-medium">{{ __('Bukti') }}</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($trip->costs as $c)
                                <tr>
                                    <td class="py-2 pr-4">{{ $labels[$c->category->value] }}</td>
                                    <td class="py-2 pr-4 text-right tabular-nums">{{ $rp($c->planned_amount) }}</td>
                                    <td class="py-2 pr-4 text-right tabular-nums">{{ $rp($c->actual_amount) }}</td>
                                    <td class="py-2">@if ($c->receipt_path)<a class="text-primary-600 hover:underline" href="{{ route('business-trips.receipt', [$trip, $c->category->value]) }}">{{ __('Unduh') }}</a>@else — @endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="font-medium"><tr>
                            <td class="py-2 pr-4">{{ __('Total') }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">{{ $rp($trip->total_budget) }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">{{ $rp($trip->realized_amount) }}</td>
                            <td></td>
                        </tr></tfoot>
                    </table>
                </div>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-gray-600">{{ __('Uang muka') }}</dt><dd class="tabular-nums text-gray-900">{{ $rp($trip->advance_amount) }}</dd></div>
                    @if ($settlement !== null)
                        <div><dt class="text-gray-600">{{ __('Selisih') }}</dt>
                            <dd class="font-medium tabular-nums text-gray-900">{{ $rp(abs($settlement)) }} —
                                {{ $settlement > 0 ? __('perusahaan membayar kekurangan') : ($settlement < 0 ? __('dikembalikan karyawan') : __('sesuai uang muka')) }}</dd></div>
                    @endif
                </dl>
            </x-ui.card>

            @include('approvals.partials.history', ['approval' => $trip->approvalRequest])
        </div>

        <div class="grid content-start gap-6">
            @if ($isOwner)
                @if (in_array($trip->status->value, ['DRAFT', 'RETURNED'], true))
                    <x-ui.card :title="__('Tindakan')">
                        <div class="flex flex-wrap gap-2">
                            <x-ui.button variant="secondary" :href="route('business-trips.edit', $trip)">{{ __('Ubah') }}</x-ui.button>
                            <form method="POST" action="{{ route('business-trips.submit', $trip) }}" x-data="{ busy: false }" x-on:submit="busy = true">
                                @csrf <x-ui.button x-bind:disabled="busy">{{ $trip->status->value === 'RETURNED' ? __('Ajukan ulang') : __('Ajukan') }}</x-ui.button>
                            </form>
                        </div>
                    </x-ui.card>
                @endif
                @if ($trip->status->value === 'APPROVED' && $ended)
                    <x-ui.card :title="__('Realisasi')">
                        <x-ui.button :href="route('business-trips.realization', $trip)">{{ __('Isi realisasi biaya') }}</x-ui.button>
                    </x-ui.card>
                @endif
                @if (in_array($trip->status->value, ['DRAFT', 'PENDING', 'RETURNED', 'APPROVED'], true))
                    @include('approvals.partials.cancel-form', ['action' => route('business-trips.cancel', $trip), 'status' => $trip->status->value === 'DRAFT' ? 'PENDING' : $trip->approvalRequest?->status->value])
                @endif
            @endif
        </div>
    </div>
</x-layouts.app>
