<x-layouts.guest :title="__('Masuk')">
    <x-ui.card>
        <h1 class="mb-4 text-xl font-semibold">{{ __('Masuk ke HCMS') }}</h1>
        <form method="POST" action="{{ route('login.store') }}" class="space-y-4" novalidate>
            @csrf
            <x-ui.input name="email" type="email" :label="__('Email')" autocomplete="username" required autofocus />
            <x-ui.input name="password" type="password" :label="__('Password')" autocomplete="current-password" required />
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="remember" value="1" class="size-4 rounded border-gray-300"> {{ __('Ingat saya') }}
            </label>
            <x-ui.button class="w-full">{{ __('Masuk') }}</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.guest>
