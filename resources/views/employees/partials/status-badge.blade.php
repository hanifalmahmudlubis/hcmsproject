@php $tone = ['ACTIVE' => 'success', 'INACTIVE' => 'gray', 'TERMINATED' => 'danger'][$status->value] ?? 'gray'; @endphp
<x-ui.badge :color="$tone">{{ ['ACTIVE' => __('Aktif'), 'INACTIVE' => __('Nonaktif'), 'TERMINATED' => __('Berhenti')][$status->value] ?? $status->value }}</x-ui.badge>
