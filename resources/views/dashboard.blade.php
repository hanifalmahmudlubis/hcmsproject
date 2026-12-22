@php
    $user = auth()->user();
    $displayTz = config('hcms.display_timezone');
    $rp = fn (int $v) => 'Rp '.number_format($v, 0, ',', '.');
    $month = fn ($period) => \Carbon\Carbon::create($period->year, $period->month)->locale('id')->translatedFormat('F Y');
    $shortcuts = [
        ['label' => __('Ajukan Cuti'), 'route' => 'leave-requests.create', 'icon' => 'calendar-days'],
        ['label' => __('Ajukan Izin'), 'route' => 'permission-requests.create', 'icon' => 'document-plus'],
        ['label' => __('Ajukan Lembur'), 'route' => 'overtime-requests.create', 'icon' => 'moon'],
        ['label' => __('Perjalanan Dinas'), 'route' => 'business-trips.create', 'icon' => 'briefcase'],
        ['label' => __('Koreksi Absen'), 'route' => 'attendance-corrections.create', 'icon' => 'clock'],
        ['label' => __('Slip Gaji'), 'route' => 'payslips.index', 'icon' => 'banknotes'],
    ];
@endphp
<x-layouts.app :title="__('Beranda')">
    <x-ui.page-header :title="__('Halo, :name', ['name' => $user->name])" :description="__('Ringkasan pekerjaan Anda hari ini.')" />

    <div class="grid gap-5 lg:grid-cols-3">
        @if ($employee)
            {{-- Kartu absen: aksi utama Beranda --}}
            <section class="flex flex-col justify-between gap-6 rounded-lg bg-primary-600 p-6 text-white lg:row-span-2" aria-labelledby="absen-title">
                <div>
                    <h2 id="absen-title" class="text-sm font-medium">{{ __('Absensi hari ini') }}</h2>
                    <p class="tabular mt-2 text-4xl font-semibold tracking-tight">{{ now($tz)->format('H:i') }}</p>
                    <p class="mt-1 text-sm">{{ now($tz)->locale('id')->translatedFormat('l, d F Y') }}</p>
                </div>
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div class="rounded-md bg-primary-700 px-4 py-3"><dt>{{ __('Masuk') }}</dt><dd class="tabular mt-0.5 text-lg font-semibold">{{ $today?->check_in_at?->setTimezone($tz)->format('H:i') ?? '—' }}</dd></div>
                    <div class="rounded-md bg-primary-700 px-4 py-3"><dt>{{ __('Pulang') }}</dt><dd class="tabular mt-0.5 text-lg font-semibold">{{ $today?->check_out_at?->setTimezone($tz)->format('H:i') ?? '—' }}</dd></div>
                </dl>
                <a href="{{ route($today?->check_out_at ? 'attendance.index' : 'attendance.check-in') }}"
                    class="flex min-h-12 items-center justify-center gap-2 rounded-md bg-white px-4 font-semibold text-primary-700 transition-colors duration-150 hover:bg-primary-50 focus-visible:outline-white">
                    {{ $today?->check_out_at ? __('Lihat riwayat') : ($today?->check_in_at ? __('Check-out sekarang') : __('Check-in sekarang')) }}
                    <x-ui.icon name="arrow-right" class="size-5" />
                </a>
            </section>

            <div class="grid grid-cols-2 gap-3 sm:gap-5 lg:col-span-2">
                <x-ui.stat icon="calendar-days" :label="__('Sisa cuti')" :value="$leaveBalance === null ? __('Lihat saldo') : $leaveBalance.' '.__('hari')" :href="route('leave-balances.index')" />
                <x-ui.stat icon="document-text" :label="__('Pengajuan berjalan')" :value="$pendingCount" :hint="__('Menunggu keputusan atasan')" />
                <x-ui.stat icon="check-badge" :label="__('Perlu persetujuan Anda')" :value="$inbox->total()" :href="route('approvals.inbox')" />
                <x-ui.stat icon="banknotes" :label="__('Slip gaji terakhir')" :value="$payslip ? $month($payslip->run->period) : __('Belum ada')" :href="$payslip ? route('payslips.show', $payslip) : route('payslips.index')" />
            </div>

            <x-ui.card :title="__('Aksi cepat')" class="lg:col-span-2">
                <ul class="grid grid-cols-3 gap-2 sm:grid-cols-6">
                    @foreach ($shortcuts as $s)
                        <li><a href="{{ route($s['route']) }}" class="flex h-full flex-col items-center gap-2 rounded-md px-1 py-3 text-center text-xs font-medium text-gray-700 transition-colors duration-150 hover:bg-primary-50 hover:text-primary-700">
                            <span class="grid size-11 place-items-center rounded-md bg-primary-50 text-primary-600"><x-ui.icon :name="$s['icon']" class="size-6" /></span>{{ $s['label'] }}</a></li>
                    @endforeach
                </ul>
            </x-ui.card>
        @else
            <x-ui.stat icon="check-badge" :label="__('Perlu persetujuan Anda')" :value="$inbox->total()" :href="route('approvals.inbox')" />
        @endif

        @if ($payrollRun)
            <x-ui.stat icon="calculator" :label="__('Payroll terakhir')" :value="$month($payrollRun->period)" :hint="$payrollRun->status->label()" :href="route('payroll.runs.show', $payrollRun)" class="{{ $employee ? 'lg:col-span-3' : '' }}" />
        @endif

        @if ($team)
            @php
                $tones = ['HADIR' => 'bg-primary-600', 'TELAT' => 'bg-amber-500', 'PULANG_CEPAT' => 'bg-amber-300', 'ALPHA' => 'bg-danger-600', 'CUTI' => 'bg-sky-500', 'IZIN' => 'bg-sky-400', 'SAKIT' => 'bg-sky-300', 'DINAS' => 'bg-primary-200', 'LIBUR' => 'bg-gray-400'];
                $rows = collect($team['counts'])->filter()->map(fn ($n, $s) => [\App\Domain\Attendance\Enums\AttendanceStatus::from($s)->label(), $n, $tones[$s]])->values()
                    ->when($team['missing'], fn ($c) => $c->push([__('Belum absen'), $team['missing'], 'bg-gray-300']));
            @endphp
            <x-ui.card :title="__('Kehadiran hari ini')" class="lg:col-span-3">
                <x-slot:header><span class="text-sm text-gray-600">{{ __(':n karyawan aktif', ['n' => $team['total']]) }}</span></x-slot:header>
                <div class="flex h-3 gap-0.5 overflow-hidden rounded-full bg-gray-100" aria-hidden="true">
                    @foreach ($rows as [$label, $n, $tone])<span class="{{ $tone }}" style="flex: {{ $n }}"></span>@endforeach
                </div>
                <dl class="mt-4 flex flex-wrap gap-x-8 gap-y-3 text-sm">
                    @foreach ($rows as [$label, $n, $tone])
                        <div class="flex items-center gap-2"><span class="size-2.5 rounded-full {{ $tone }}" aria-hidden="true"></span><dt class="text-gray-600">{{ $label }}</dt><dd class="tabular font-semibold">{{ $n }}</dd></div>
                    @endforeach
                </dl>
            </x-ui.card>
        @endif

        <div class="grid content-start gap-5 lg:col-span-2">
            @if ($inbox->isNotEmpty())
                <x-ui.card :title="__('Menunggu persetujuan Anda')">
                    <x-slot:header><a href="{{ route('approvals.inbox') }}" class="text-sm font-medium text-primary-600 hover:underline">{{ __('Lihat semua') }}</a></x-slot:header>
                    <ul class="divide-y divide-gray-100">
                        @foreach ($inbox as $item)
                            <li class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                                <x-ui.avatar :name="$item->requester->full_name" />
                                <div class="min-w-0 flex-1 text-sm">
                                    <p class="truncate font-medium">{{ $item->requester->full_name }}</p>
                                    <p class="text-gray-600">{{ $item->flow->request_type->label() }} · {{ $item->submitted_at->timezone($displayTz)->locale('id')->translatedFormat('d M Y') }}</p>
                                </div>
                                <x-ui.button size="sm" variant="secondary" :href="route('approvals.show', $item)">{{ __('Tinjau') }}<span class="sr-only"> {{ $item->requester->full_name }}</span></x-ui.button>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif

            @if ($employee)
                <x-ui.card :title="__('Pengajuan terakhir')">
                    @forelse ($requests as $r)
                        <a href="{{ route('approvals.show', $r) }}" class="-mx-2 flex items-center justify-between gap-3 rounded-md px-2 py-3 text-sm transition-colors duration-150 hover:bg-primary-50">
                            <span><span class="block font-medium">{{ $r->flow->request_type->label() }}</span>
                                <span class="text-gray-600">{{ $r->submitted_at->timezone($displayTz)->locale('id')->translatedFormat('d M Y') }}</span></span>
                            <x-ui.badge :status="$r->status->value" />
                        </a>
                    @empty
                        <p class="text-sm text-gray-600">{{ __('Belum ada pengajuan. Mulai dari Aksi cepat di atas.') }}</p>
                    @endforelse
                </x-ui.card>
            @endif
        </div>

        <x-ui.card :title="__('Pengumuman')" class="self-start {{ $employee || $inbox->isNotEmpty() ? '' : 'lg:col-span-3' }}">
            <x-slot:header><a href="{{ route('announcements.index') }}" class="text-sm font-medium text-primary-600 hover:underline">{{ __('Lihat semua') }}</a></x-slot:header>
            @forelse ($announcements as $a)
                <a href="{{ route('announcements.show', $a) }}" class="-mx-2 block rounded-md px-2 py-3 text-sm transition-colors duration-150 hover:bg-primary-50">
                    <span class="font-medium">{{ $a->title }}</span>
                    @unless ($a->is_read)<x-ui.badge color="info">{{ __('Baru') }}</x-ui.badge>@endunless
                    <span class="mt-0.5 block text-gray-600">{{ $a->publish_at?->setTimezone($displayTz)->locale('id')->translatedFormat('d M Y') }}</span>
                </a>
            @empty
                <p class="text-sm text-gray-600">{{ __('Belum ada pengumuman.') }}</p>
            @endforelse
        </x-ui.card>
    </div>
</x-layouts.app>
