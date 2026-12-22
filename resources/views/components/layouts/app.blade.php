@props(['title' => null])
@php
    $company = app(\App\Support\CompanySettings::class);
    $user = auth()->user();
    $menu = app(\App\Support\Navigation::class)->forUser($user);
    $mobileNav = app(\App\Support\Navigation::class)->forUser($user, 'mobile_nav');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ $company->get('short_name') }}</title>
    <style>:root { --brand-primary: #{{ preg_replace('/[^0-9a-fA-F]/', '', (string) $company->get('primary_color')) }}; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full" x-data="{ nav: false }">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2">{{ __('Lewati ke konten') }}</a>

    {{-- Sidebar (desktop) / drawer (mobile) --}}
    <div x-show="nav" x-cloak class="fixed inset-0 z-30 bg-gray-900/50 lg:hidden" @click="nav = false"></div>
    <aside :class="nav ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-gray-200 bg-white transition-transform lg:translate-x-0" aria-label="{{ __('Navigasi utama') }}">
        <div class="flex h-16 items-center justify-between gap-2 px-4">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-md bg-primary-600 text-white"><x-ui.icon name="briefcase" class="size-5" /></span>
                <span class="line-clamp-2 text-sm font-semibold leading-tight text-gray-900">{{ $company->get('name') }}</span>
            </a>
            <button type="button" class="grid size-11 place-items-center rounded-md text-gray-600 hover:bg-gray-100 lg:hidden" @click="nav = false" aria-label="{{ __('Tutup menu') }}"><x-ui.icon name="x-mark" /></button>
        </div>
        <nav class="flex-1 overflow-y-auto px-3 py-3">
            <ul class="space-y-1">
                @php $group = null; @endphp
                @foreach ($menu as $item)
                    @if (($item['group'] ?? null) !== $group)
                        @php $group = $item['group'] ?? null; @endphp
                        <li class="px-3 pb-1 pt-5 text-xs font-medium text-gray-500">{{ __($group) }}</li>
                    @endif
                    @php $active = \App\Support\Navigation::isActive($item); @endphp
                    <li>
                        @isset($item['children'])
                            <details @if ($active) open @endif class="group">
                                <summary class="flex cursor-pointer list-none items-center gap-3 min-h-10 rounded-md px-3 py-2 text-sm font-medium transition-colors duration-150 hover:bg-gray-100 {{ $active ? 'text-primary-700' : 'text-gray-700' }}">
                                    <x-ui.icon :name="$item['icon'] ?? 'folder'" class="size-5 {{ $active ? 'text-primary-600' : 'text-gray-500' }}" />
                                    <span class="flex-1">{{ __($item['label']) }}</span>
                                    <x-ui.icon name="chevron-down" class="size-4 text-gray-400 transition group-open:rotate-180" />
                                </summary>
                                <ul class="ml-5.5 mt-1 space-y-0.5 border-l border-gray-200 pl-3">
                                    @foreach ($item['children'] as $child)
                                        @php $childActive = \App\Support\Navigation::isActive($child); @endphp
                                        <li><a href="{{ route($child['route']) }}" @if ($childActive) aria-current="page" @endif
                                            class="block rounded-md px-3 py-2 text-sm transition-colors duration-150 {{ $childActive ? 'bg-primary-50 font-medium text-primary-700' : 'text-gray-600 hover:bg-gray-100' }}">{{ __($child['label']) }}</a></li>
                                    @endforeach
                                </ul>
                            </details>
                        @else
                            <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                                class="flex min-h-10 items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors duration-150 {{ $active ? 'bg-primary-600 text-white' : 'text-gray-700 hover:bg-gray-100' }}">
                                <x-ui.icon :name="$item['icon'] ?? 'folder'" class="size-5 {{ $active ? 'text-white' : 'text-gray-500' }}" />
                                {{ __($item['label']) }}
                            </a>
                        @endisset
                    </li>
                @endforeach
            </ul>
        </nav>
    </aside>

    <div class="flex min-h-full flex-col lg:pl-64">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-gray-200 bg-white px-4 sm:px-6">
            <button type="button" class="grid size-11 place-items-center rounded-md text-gray-600 hover:bg-gray-100 lg:hidden" @click="nav = true" aria-label="{{ __('Buka menu') }}"><x-ui.icon name="bars-3" /></button>
            <p class="min-w-0 flex-1 truncate text-sm text-gray-600"><span class="lg:hidden">{{ $company->get('short_name') }}</span><span class="hidden lg:inline">{{ now(config('hcms.display_timezone'))->locale('id')->translatedFormat('l, d F Y') }}</span></p>
            @php $unread = $user->unreadNotifications()->count(); @endphp
            <a href="{{ route('notifications.index') }}" class="relative grid size-11 place-items-center rounded-md text-gray-600 hover:bg-gray-100"
               aria-label="{{ $unread ? __(':n notifikasi belum dibaca', ['n' => $unread]) : __('Notifikasi') }}">
                <x-ui.icon name="bell" class="size-5" />
                @if ($unread)
                    <span class="absolute right-1 top-1 min-w-4 rounded-full bg-danger-600 px-1 text-center text-[10px] font-semibold leading-4 text-white" aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</span>
                @endif
            </a>
            <a href="{{ route('profile.show') }}" class="flex items-center gap-2 rounded-md p-1 text-sm font-medium text-gray-800 hover:bg-gray-100" aria-label="{{ __('Profil') }}: {{ $user->name }}">
                <x-ui.avatar :name="$user->name" /><span class="hidden max-w-40 truncate md:block">{{ $user->name }}</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="inline-flex items-center min-h-11 min-w-11 justify-center gap-1.5 rounded-md px-2 text-sm text-gray-700 hover:bg-gray-100">
                    <x-ui.icon name="logout" class="size-5" /><span class="sr-only sm:not-sr-only">{{ __('Keluar') }}</span>
                </button>
            </form>
        </header>

        <main id="main" class="mx-auto w-full max-w-7xl flex-1 px-4 pb-28 pt-6 sm:px-6 lg:px-8 lg:pb-10">
            @if (session('status'))
                <x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>
            @endif
            {{ $slot }}
        </main>
    </div>

    {{-- Bottom navigation (mobile) — docs/16 §4 --}}
    <nav class="fixed inset-x-0 bottom-0 z-20 border-t border-gray-200 bg-white pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="{{ __('Navigasi bawah') }}">
        <ul class="grid" style="grid-template-columns: repeat({{ max(count($mobileNav), 1) }}, minmax(0, 1fr))">
            @foreach ($mobileNav as $item)
                @php $active = \App\Support\Navigation::isActive($item); @endphp
                <li><a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                    class="flex min-h-16 flex-col items-center justify-center gap-0.5 text-xs {{ $active ? 'font-semibold text-primary-700' : 'text-gray-600' }}">
                    <x-ui.icon :name="$item['icon']" class="size-6" />{{ __($item['label']) }}</a></li>
            @endforeach
        </ul>
    </nav>
    @livewireScripts
</body>
</html>
