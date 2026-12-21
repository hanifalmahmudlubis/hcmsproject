<x-layouts.app :title="$isOwn ? __('Dokumen Saya') : __('Dokumen Karyawan')">
    <x-ui.page-header :title="$isOwn ? __('Dokumen Saya') : __('Dokumen Karyawan')" :description="$employee->full_name"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Dokumen') => null]" />

    @if (session('status'))<x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-ui.card>
                @if ($documents->isEmpty())
                    <x-ui.empty-state :title="__('Belum ada dokumen')" :description="__('Dokumen yang diunggah HR akan tampil di sini.')" />
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <caption class="sr-only">{{ __('Daftar dokumen') }}</caption>
                            <thead class="text-left text-gray-600">
                                <tr>
                                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Judul') }}</th>
                                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Kategori') }}</th>
                                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Berlaku s/d') }}</th>
                                    <th scope="col" class="py-2 font-medium"><span class="sr-only">{{ __('Aksi') }}</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($documents as $d)
                                    <tr class="align-top">
                                        <td class="py-2 pr-4">{{ $d->title }}@if ($d->number)<div class="text-gray-600">{{ $d->number }}</div>@endif</td>
                                        <td class="py-2 pr-4 whitespace-nowrap">{{ $d->category->label() }}</td>
                                        <td class="py-2 pr-4 whitespace-nowrap">{{ $d->expires_at?->locale('id')->translatedFormat('d M Y') ?? '—' }}</td>
                                        <td class="py-2 whitespace-nowrap">
                                            <a href="{{ URL::temporarySignedRoute('documents.download', now()->addMinutes(5), ['document' => $d->public_id]) }}" class="font-medium text-primary-600 hover:underline">{{ __('Unduh') }}</a>
                                            @if ($canManage)
                                                <form method="POST" action="{{ route('documents.destroy', $d) }}" class="ml-3 inline" onsubmit="return confirm(@js(__('Hapus dokumen ini?')))">
                                                    @csrf @method('DELETE')
                                                    <button class="font-medium text-danger-600 hover:underline">{{ __('Hapus') }}</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">{{ $documents->links() }}</div>
                @endif
            </x-ui.card>
        </div>

        @if ($canManage)
            <x-ui.card :title="__('Unggah dokumen')">
                <form method="POST" action="{{ route('employees.documents.store', $employee) }}" enctype="multipart/form-data" class="grid gap-4" x-data="{ busy: false }" x-on:submit="busy = true">
                    @csrf
                    <div>
                        <label for="category" class="block text-sm font-medium text-gray-900">{{ __('Kategori') }}</label>
                        <select id="category" name="category" required class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-base sm:text-sm">
                            @foreach (\App\Domain\Document\Enums\DocumentCategory::cases() as $c)
                                <option value="{{ $c->value }}" @selected(old('category') === $c->value)>{{ $c->label() }}</option>
                            @endforeach
                        </select>
                        @error('category')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                    </div>
                    <x-ui.input name="title" :label="__('Judul')" required />
                    <x-ui.input name="number" :label="__('Nomor')" />
                    <x-ui.input type="date" name="issued_at" :label="__('Tanggal terbit')" />
                    <x-ui.input type="date" name="expires_at" :label="__('Berlaku s/d')" />
                    <x-ui.input type="file" name="file" :label="__('File')" :hint="__('PDF, JPG, atau PNG, maksimal 5 MB.')" accept=".pdf,.jpg,.jpeg,.png" required />
                    <x-ui.button x-bind:disabled="busy">{{ __('Unggah') }}</x-ui.button>
                </form>
            </x-ui.card>
        @endif
    </div>
</x-layouts.app>
