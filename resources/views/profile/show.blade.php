<x-layouts.app :title="__('Profil Saya')">
    <x-ui.page-header :title="__('Profil Saya')" />
    <x-ui.card>
        <dl class="grid gap-4 sm:grid-cols-2">
            <div><dt class="text-sm text-gray-600">{{ __('Nama') }}</dt><dd class="font-medium">{{ $user->name }}</dd></div>
            <div><dt class="text-sm text-gray-600">{{ __('Email') }}</dt><dd class="font-medium">{{ $user->email }}</dd></div>
            <div><dt class="text-sm text-gray-600">{{ __('Peran') }}</dt><dd class="font-medium">{{ $user->getRoleNames()->implode(', ') }}</dd></div>
        </dl>
    </x-ui.card>
</x-layouts.app>
