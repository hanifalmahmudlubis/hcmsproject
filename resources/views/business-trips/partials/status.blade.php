{{-- @include('business-trips.partials.status', ['status' => 'APPROVED']) — COMPLETED belum ada di mapping badge global. --}}
@if ($status === 'COMPLETED')<x-ui.badge color="success">{{ __('Selesai') }}</x-ui.badge>@else<x-ui.badge :status="$status" />@endif
