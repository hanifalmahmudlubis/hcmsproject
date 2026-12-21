<x-layouts.app :title="__('User & Role')">
    <x-ui.page-header :title="__('User & Role')" :description="__('Kelola role dan status aktif akun pengguna.')"
        :breadcrumbs="[__('Beranda') => route('dashboard'), __('Pengaturan') => null, __('User & Role') => null]" />

    <x-ui.card>
        <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
            <div class="min-w-56 flex-1"><x-ui.input name="q" type="search" :label="__('Cari nama/email')" :value="$search" /></div>
            <x-ui.button variant="secondary">{{ __('Cari') }}</x-ui.button>
        </form>

        @if ($users->isEmpty())
            <x-ui.empty-state icon="users" :title="__('Tidak ada user')" />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <caption class="sr-only">{{ __('Daftar user') }}</caption>
                    <thead class="text-left text-gray-600">
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Nama') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Role') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Karyawan') }}</th>
                            <th scope="col" class="py-2 pr-4 font-medium">{{ __('Status') }}</th>
                            <th scope="col" class="py-2 font-medium"><span class="sr-only">{{ __('Aksi') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($users as $u)
                            <tr>
                                <th scope="row" class="py-2 pr-4 text-left font-normal">
                                    <div class="font-medium text-gray-900">{{ $u->name }}</div>
                                    <div class="text-xs text-gray-600">{{ $u->email }}</div>
                                </th>
                                <td class="py-2 pr-4">{{ $u->roles->pluck('name')->reject(fn ($r) => $r === 'employee')->join(', ') ?: 'employee' }}</td>
                                <td class="py-2 pr-4">{{ $u->employee?->full_name ?? '—' }}</td>
                                <td class="py-2 pr-4">
                                    <x-ui.badge :color="$u->is_active ? 'success' : 'gray'">{{ $u->is_active ? __('Aktif') : __('Nonaktif') }}</x-ui.badge>
                                </td>
                                <td class="py-2 text-right">
                                    <a href="{{ route('settings.users.edit', $u) }}" class="text-primary-600 hover:underline">{{ __('Ubah') }}<span class="sr-only"> {{ $u->name }}</span></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $users->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
