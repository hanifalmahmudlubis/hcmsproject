<x-layouts.app :title="$application->candidate->name">
    <x-ui.page-header :title="$application->candidate->name" :breadcrumbs="[__('Beranda') => route('dashboard'), __('Lamaran') => route('applications.index'), __('Detail') => null]" />
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="grid gap-6 lg:col-span-2">
            <x-ui.card :title="__('Kandidat')">
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-gray-600">{{ __('Lowongan') }}</dt><dd class="text-gray-900">{{ $application->posting->title }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Status') }}</dt><dd><x-ui.badge :status="$application->status->value" /> <span class="text-gray-700">{{ $application->stage->value }}</span></dd></div>
                    <div><dt class="text-gray-600">{{ __('Email') }}</dt><dd class="text-gray-900">{{ $application->candidate->email }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('Telepon') }}</dt><dd class="text-gray-900">{{ $application->candidate->phone ?? '—' }}</dd></div>
                    <div><dt class="text-gray-600">{{ __('CV') }}</dt><dd>@if ($application->candidate->cv_path)<a class="text-primary-600 hover:underline" href="{{ route('applications.cv', $application) }}">{{ __('Unduh CV (PDF)') }}</a>@else — @endif</dd></div>
                </dl>
            </x-ui.card>
            <x-ui.card :title="__('Riwayat tahapan')">
                <ol class="grid gap-2 text-sm">
                    @forelse ($application->activities->where('event', 'stage') as $h)
                        <li><span class="font-medium">{{ $h->properties['from'] ?? '—' }} → {{ $h->properties['to'] ?? '' }}</span> · {{ $h->causer?->name }} · {{ $h->created_at->setTimezone(config('hcms.display_timezone'))->format('d M Y H:i') }}@if ($h->properties['note'] ?? null)<br><span class="text-gray-600">{{ $h->properties['note'] }}</span>@endif</li>
                    @empty <li class="text-gray-600">{{ __('Belum ada perubahan tahap.') }}</li> @endforelse
                </ol>
            </x-ui.card>
        </div>
        <div class="grid content-start gap-6">
            @if ($application->status === \App\Domain\Recruitment\Enums\ApplicationStatus::ACTIVE)
                <x-ui.card :title="__('Pindah tahap')">
                    <form method="POST" action="{{ route('applications.stage', $application) }}" class="grid gap-3">
                        @csrf
                        <div><label for="stage" class="block text-sm font-medium text-gray-900">{{ __('Tahap') }}</label>
                            <select id="stage" name="stage" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-base shadow-sm focus:outline-2 focus:outline-primary-600 sm:text-sm">
                                @foreach (\App\Domain\Recruitment\Enums\ApplicationStage::cases() as $s)<option value="{{ $s->value }}" @selected($s === $application->stage)>{{ $s->value }}</option>@endforeach
                                <option value="REJECTED">{{ __('Tolak (REJECTED)') }}</option>
                            </select>
                            @error('stage')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror</div>
                        <x-ui.input name="note" :label="__('Catatan')" />
                        <div><x-ui.button>{{ __('Simpan') }}</x-ui.button></div>
                    </form>
                </x-ui.card>
                @if ($application->stage === \App\Domain\Recruitment\Enums\ApplicationStage::OFFERING)
                    <x-ui.card :title="__('Jadikan karyawan (HIRED)')">
                        <form method="POST" action="{{ route('applications.hire', $application) }}" class="grid gap-3" x-data="{ busy: false }" x-on:submit="busy = true">
                            @csrf
                            <x-ui.input name="employee_number" :label="__('NIK karyawan')" required />
                            <x-ui.input type="date" name="join_date" :label="__('Tanggal bergabung')" :value="$today" required />
                            <div><label for="employment_type" class="block text-sm font-medium text-gray-900">{{ __('Jenis hubungan kerja') }}</label>
                                <select id="employment_type" name="employment_type" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-base shadow-sm sm:text-sm">
                                    @foreach (\App\Domain\Employee\Enums\EmploymentType::cases() as $t)<option value="{{ $t->value }}">{{ $t->value }}</option>@endforeach
                                </select>@error('employment_type')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror</div>
                            @error('join_date')<p class="text-sm text-danger-600">{{ $message }}</p>@enderror
                            <div><x-ui.button x-bind:disabled="busy">{{ __('Jadikan karyawan') }}</x-ui.button></div>
                        </form>
                    </x-ui.card>
                @endif
            @endif
        </div>
    </div>
</x-layouts.app>
