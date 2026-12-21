{{-- Tabel (desktop) + kartu (mobile) karyawan; $employees = paginator dengan assignments aktif ter-eager-load. --}}
@if ($employees->isEmpty())
    <x-ui.empty-state icon="user-group" :title="__('Belum ada karyawan')" :description="__('Tidak ada karyawan yang cocok dengan filter atau dalam cakupan Anda.')" />
@else
    <div class="hidden overflow-x-auto sm:block">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-gray-600">
                <tr>
                    <th scope="col" class="px-4 py-2 font-medium">{{ __('NIK') }}</th>
                    <th scope="col" class="px-4 py-2 font-medium">{{ __('Nama') }}</th>
                    <th scope="col" class="px-4 py-2 font-medium">{{ __('Jabatan') }}</th>
                    <th scope="col" class="px-4 py-2 font-medium">{{ __('Unit') }}</th>
                    <th scope="col" class="px-4 py-2 font-medium">{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @foreach ($employees as $emp)
                    @php $cur = $emp->assignments->first(); @endphp
                    <tr>
                        <td class="px-4 py-2 tabular-nums">{{ $emp->employee_number }}</td>
                        <td class="px-4 py-2"><a href="{{ route('employees.show', $emp) }}" class="font-medium text-primary-700 hover:underline">{{ $emp->full_name }}</a></td>
                        <td class="px-4 py-2">{{ $cur?->position->name ?? '—' }}</td>
                        <td class="px-4 py-2">{{ $cur?->position->orgUnit->name ?? '—' }}</td>
                        <td class="px-4 py-2">@include('employees.partials.status-badge', ['status' => $emp->status])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <ul class="divide-y divide-gray-200 sm:hidden">
        @foreach ($employees as $emp)
            @php $cur = $emp->assignments->first(); @endphp
            <li class="py-3">
                <a href="{{ route('employees.show', $emp) }}" class="flex items-start justify-between gap-3">
                    <span>
                        <span class="block font-medium text-gray-900">{{ $emp->full_name }}</span>
                        <span class="block text-sm text-gray-600">{{ $emp->employee_number }} · {{ $cur?->position->name ?? '—' }}</span>
                        <span class="block text-sm text-gray-600">{{ $cur?->position->orgUnit->name ?? '' }}</span>
                    </span>
                    @include('employees.partials.status-badge', ['status' => $emp->status])
                </a>
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $employees->links() }}</div>
@endif
