<nav aria-label="{{ __('Master absensi') }}" class="mb-4 flex flex-wrap gap-2 text-sm">
    @foreach (['work-locations.index' => __('Lokasi Kerja'), 'work-schedules.index' => __('Jadwal Kerja'), 'holidays.index' => __('Hari Libur')] as $r => $label)
        <a href="{{ route($r) }}" @if (request()->routeIs(str_replace('.index', '.*', $r))) aria-current="page" @endif
            class="rounded-md px-3 py-1.5 {{ request()->routeIs(str_replace('.index', '.*', $r)) ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-800 hover:bg-gray-200' }}">{{ $label }}</a>
    @endforeach
</nav>
