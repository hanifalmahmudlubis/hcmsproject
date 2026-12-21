<x-layouts.app :title="__('Detail Penilaian Kinerja')">
    <x-ui.page-header :title="__('Detail Penilaian Kinerja')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Penilaian Kinerja') => route('performance.reviews.index'), __('Detail') => null]" />
    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @foreach (['status', 'items', 'actuals', 'final_score'] as $f)@error($f)<x-ui.alert type="danger" class="mb-4">{{ $message }}</x-ui.alert>@enderror @endforeach
    @php $st = $review->status->value; @endphp

    <x-ui.card :title="$review->period->name" class="mb-6">
        <dl class="grid gap-3 text-sm sm:grid-cols-3">
            <div><dt class="text-gray-600">{{ __('Karyawan') }}</dt><dd class="font-medium text-gray-900">{{ $review->employee->full_name }}</dd></div>
            <div><dt class="text-gray-600">{{ __('Atasan penilai') }}</dt><dd class="text-gray-900">{{ $review->reviewer?->full_name ?? '—' }}</dd></div>
            <div><dt class="text-gray-600">{{ __('Status') }}</dt><dd>{{ __(['TARGET_SETTING'=>'Penetapan Target','SELF_ASSESSMENT'=>'Self-assessment','MANAGER_ASSESSMENT'=>'Penilaian Atasan','CALIBRATION'=>'Kalibrasi','FINAL'=>'Final'][$st]) }}</dd></div>
            <div><dt class="text-gray-600">{{ __('Skor self') }}</dt><dd class="tabular-nums">{{ $review->self_score ?? '—' }}</dd></div>
            <div><dt class="text-gray-600">{{ __('Skor atasan') }}</dt><dd class="tabular-nums">{{ $showAll ? ($review->manager_score ?? '—') : '—' }}</dd></div>
            <div><dt class="text-gray-600">{{ __('Skor akhir / kategori') }}</dt><dd class="tabular-nums">{{ $showAll ? ($review->final_score ?? '—') : '—' }} {{ $showAll ? $review->category?->value : '' }}</dd></div>
        </dl>
        <p class="mt-3 text-sm"><a class="text-primary-600 hover:underline" href="{{ route('performance.employees.reviews', $review->employee) }}">{{ __('Lihat riwayat penilaian karyawan') }}</a></p>
    </x-ui.card>

    @php $assessing = ($st === 'SELF_ASSESSMENT' && $canSelf) || ($st === 'MANAGER_ASSESSMENT' && $canAssess); @endphp
    @if ($st === 'TARGET_SETTING' && $canAssess)
        <x-ui.card :title="__('Tetapkan KPI (total bobot 100%)')">
            <form method="POST" action="{{ route('performance.reviews.targets', $review) }}" class="grid gap-4">
                @csrf @method('PUT')
                @for ($n = 0; $n < 8; $n++)
                    <fieldset class="grid gap-2 sm:grid-cols-5">
                        <legend class="sr-only">{{ __('KPI :n', ['n' => $n + 1]) }}</legend>
                        <x-ui.input name="items[{{ $n }}][name]" :id="'name'.$n" :label="__('KPI :n', ['n' => $n + 1])" :value="old('items.'.$n.'.name')" />
                        <x-ui.input name="items[{{ $n }}][weight]" :id="'weight'.$n" type="number" step="0.01" :label="__('Bobot (%)')" :value="old('items.'.$n.'.weight')" />
                        <x-ui.input name="items[{{ $n }}][target]" :id="'target'.$n" type="number" step="0.01" :label="__('Target')" :value="old('items.'.$n.'.target')" />
                        <x-ui.input name="items[{{ $n }}][unit]" :id="'unit'.$n" :label="__('Satuan')" :value="old('items.'.$n.'.unit')" />
                        <div>
                            <label for="pol{{ $n }}" class="block text-sm font-medium text-gray-900">{{ __('Polaritas') }}</label>
                            <select id="pol{{ $n }}" name="items[{{ $n }}][polarity]" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-base sm:text-sm">
                                <option value="HIGHER_BETTER">{{ __('Makin tinggi makin baik') }}</option>
                                <option value="LOWER_BETTER" @selected(old('items.'.$n.'.polarity') === 'LOWER_BETTER')>{{ __('Makin rendah makin baik') }}</option>
                            </select>
                        </div>
                    </fieldset>
                @endfor
                <div><x-ui.button>{{ __('Simpan & lanjutkan') }}</x-ui.button></div>
            </form>
        </x-ui.card>
    @elseif ($items->isNotEmpty())
        <x-ui.card :title="__('KPI')">
            @if ($assessing)<form method="POST" action="{{ route($st === 'SELF_ASSESSMENT' ? 'performance.reviews.self-assess' : 'performance.reviews.manager-assess', $review) }}">@csrf @endif
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <caption class="sr-only">{{ __('Daftar KPI') }}</caption>
                    <thead class="text-left text-gray-600"><tr>
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('KPI') }}</th>
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('Bobot') }}</th>
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('Target') }}</th>
                        <th scope="col" class="py-2 pr-4 font-medium">{{ __('Realisasi') }}</th>
                        <th scope="col" class="py-2 font-medium">{{ __('Skor') }}</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($items as $n => $i)
                            <tr>
                                <td class="py-2 pr-4">{{ $i->name }}</td>
                                <td class="py-2 pr-4 tabular-nums">{{ rtrim(rtrim($i->weight, '0'), '.') }}%</td>
                                <td class="py-2 pr-4 tabular-nums">{{ $i->target }} {{ $i->unit }}</td>
                                <td class="py-2 pr-4 tabular-nums">
                                    @if ($assessing)
                                        <label class="sr-only" for="actual{{ $n }}">{{ __('Realisasi :name', ['name' => $i->name]) }}</label>
                                        <input id="actual{{ $n }}" name="actuals[]" type="number" step="0.01" min="0" required value="{{ old('actuals.'.$n, $i->actual) }}" class="w-32 rounded-md border border-gray-300 px-2 py-1 text-base sm:text-sm">
                                    @else {{ $i->actual ?? '—' }} @endif
                                </td>
                                <td class="py-2 tabular-nums">{{ $i->score ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($assessing)<div class="mt-4"><x-ui.button>{{ __('Kirim penilaian') }}</x-ui.button></div></form>@endif
        </x-ui.card>
    @endif

    @if ($st === 'CALIBRATION' && $canFinalize)
        <x-ui.card :title="__('Kalibrasi & finalisasi')" class="mt-6">
            <form method="POST" action="{{ route('performance.reviews.finalize', $review) }}" class="grid max-w-sm gap-4">
                @csrf
                <x-ui.input name="final_score" type="number" step="0.01" min="0" max="120" :label="__('Skor akhir')" :value="$review->manager_score" :hint="__('Kosongkan untuk memakai skor atasan.')" />
                <x-ui.button>{{ __('Finalisasi') }}</x-ui.button>
            </form>
        </x-ui.card>
    @endif
</x-layouts.app>
