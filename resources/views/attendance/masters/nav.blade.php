<nav aria-label="{{ __('Master absensi') }}" class="mb-4 flex flex-wrap gap-2 text-sm">
    @foreach (['work-locations.index' => __('Lokasi Kerja'), 'work-schedules.index' => __('Jadwal Kerja'), 'holidays.index' => __('Hari Libur')] as $r => $label)
        <a href="{{ route($r) }}" @if (request()->routeIs(str_replace('.index', '.*', $r))) aria-current="page" @endif
            class="inline-flex min-h-11 items-center rounded-md px-4 sm:min-h-9 {{ request()->routeIs(str_replace('.index', '.*', $r)) ? 'bg-primary-600 text-white' : 'border border-gray-200 bg-white text-gray-700 hover:bg-primary-50' }}">{{ $label }}</a>
    @endforeach
</nav>
