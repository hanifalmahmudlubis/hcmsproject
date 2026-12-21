@php $tz = config('hcms.display_timezone'); @endphp
<x-layouts.app :title="__('Audit Log')">
    <x-ui.page-header :title="__('Audit Log')" :description="__('Jejak aksi sensitif. Data identitas, rahasia, dan nominal gaji dimasking.')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengaturan') => null, __('Audit Log') => null]" />

    <x-ui.card class="mb-6">
        <form method="GET" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
            <x-ui.input name="event" :label="__('Event')" :value="$filters['event'] ?? ''" />
            <x-ui.input name="causer" :label="__('ID pelaku (public id)')" :value="$filters['causer'] ?? ''" />
            <x-ui.input name="subject_type" :label="__('Jenis objek (mis. Employee)')" :value="$filters['subject_type'] ?? ''" />
            <x-ui.input name="date_from" type="date" :label="__('Dari')" :value="$filters['date_from'] ?? ''" />
            <x-ui.input name="date_to" type="date" :label="__('Sampai')" :value="$filters['date_to'] ?? ''" />
            <div class="flex gap-2"><x-ui.button variant="secondary">{{ __('Terapkan') }}</x-ui.button>
                <x-ui.button variant="ghost" :href="route('settings.audit-logs.index')">{{ __('Reset') }}</x-ui.button></div>
        </form>
    </x-ui.card>

    <x-ui.card>
        @if ($logs->isEmpty())
            <x-ui.empty-state icon="folder" :title="__('Tidak ada catatan')" />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <caption class="sr-only">{{ __('Audit log') }}</caption>
                    <thead class="text-left text-gray-600">
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Waktu') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Event') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Pelaku') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Objek') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Detail') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 align-top">
                        @foreach ($logs as $log)
                            <tr>
                                <td class="whitespace-nowrap py-2 pr-4 tabular-nums">{{ $log->created_at->setTimezone($tz)->format('d/m/Y H:i') }}</td>
                                <td class="py-2 pr-4"><span class="font-mono">{{ $log->event ?? $log->description }}</span>
                                    <div class="text-xs text-gray-600">{{ $log->log_name }}</div></td>
                                <td class="py-2 pr-4">{{ $log->causer?->name ?? __('Sistem / tamu') }}</td>
                                <td class="py-2 pr-4">{{ $log->subject_type ? class_basename($log->subject_type) : '—' }}</td>
                                <td class="py-2 pr-4">
                                    @php $props = \App\Domain\System\Actions\AuditLogQuery::mask($log->properties?->toArray() ?? [], $canSeeMoney); @endphp
                                    @if ($props)
                                        <pre class="max-w-md overflow-x-auto whitespace-pre-wrap break-all text-xs text-gray-700">{{ json_encode($props, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                    @else — @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $logs->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
