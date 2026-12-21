{{-- @include('leave.partials.balances-table', ['balances' => Collection<LeaveBalance>, 'compact' => bool]) --}}
@php $service = app(\App\Domain\Leave\Services\LeaveBalanceService::class); @endphp
@if ($balances->isEmpty())
    <x-ui.empty-state :title="__('Tidak ada jenis cuti bersaldo')" />
@else
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <caption class="sr-only">{{ __('Saldo cuti') }}</caption>
            <thead class="text-left text-gray-600">
                <tr>
                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Jenis') }}</th>
                    @unless ($compact ?? false)
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('Hak') }}</th>
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('Sisa tahun lalu') }}</th>
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('Terpakai') }}</th>
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('Dalam proses') }}</th>
                    @endunless
                    <th scope="col" class="py-2 font-medium">{{ __('Tersedia') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 tabular-nums">
                @foreach ($balances as $b)
                    <tr>
                        <td class="py-2 pr-4 font-medium text-gray-900">{{ $b->leaveType->name }}</td>
                        @unless ($compact ?? false)
                            <td class="py-2 pr-4">{{ $b->entitled }}</td>
                            <td class="py-2 pr-4">{{ $b->carried_over }}@if ($b->carried_over && $b->expires_at) <span class="text-gray-600">({{ __('hangus :date', ['date' => $b->expires_at->locale('id')->translatedFormat('d M Y')]) }})</span>@endif</td>
                            <td class="py-2 pr-4">{{ $b->used }}</td>
                            <td class="py-2 pr-4">{{ $b->reserved }}</td>
                        @endunless
                        <td class="py-2 font-semibold text-gray-900">{{ $service->available($b) }} {{ __('hari') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
