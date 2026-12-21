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
        <div class="flex h-16 items-center justify-between border-b border-gray-200 px-4">
            <a href="{{ route('dashboard') }}" class="truncate text-base font-semibold text-primary-700">{{ $company->get('name') }}</a>
            <button type="button" class="rounded p-2 text-gray-600 lg:hidden" @click="nav = false" aria-label="{{ __('Tutup menu') }}"><x-ui.icon name="x-mark" /></button>
        </div>
        <nav class="flex-1 overflow-y-auto px-2 py-4">
            <ul class="space-y-1">
                @foreach ($menu as $item)
                    @php $active = \App\Support\Navigation::isActive($item); @endphp
                    <li>
                        @isset($item['children'])
                            <details @if ($active) open @endif class="group">
                                <summary class="flex cursor-pointer list-none items-center gap-3 rounded-md px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100">
                                    <x-ui.icon :name="$item['icon'] ?? 'folder'" class="size-5 text-gray-500" />
                                    <span class="flex-1">{{ __($item['label']) }}</span>
                                    <x-ui.icon name="chevron-down" class="size-4 text-gray-400 transition group-open:rotate-180" />
                                </summary>
                                <ul class="mt-1 space-y-1 pl-11">
                                    @foreach ($item['children'] as $child)
                                        @php $childActive = \App\Support\Navigation::isActive($child); @endphp
                                        <li><a href="{{ route($child['route']) }}" @if ($childActive) aria-current="page" @endif
                                            class="block rounded-md px-3 py-1.5 text-sm {{ $childActive ? 'bg-primary-50 font-medium text-primary-700' : 'text-gray-600 hover:bg-gray-100' }}">{{ __($child['label']) }}</a></li>
                                    @endforeach
                                </ul>
                            </details>
                        @else
                            <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                                class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium {{ $active ? 'bg-primary-50 text-primary-700' : 'text-gray-700 hover:bg-gray-100' }}">
                                <x-ui.icon :name="$item['icon'] ?? 'folder'" class="size-5 {{ $active ? 'text-primary-600' : 'text-gray-500' }}" />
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
            <button type="button" class="rounded p-2 text-gray-600 lg:hidden" @click="nav = true" aria-label="{{ __('Buka menu') }}"><x-ui.icon name="bars-3" /></button>
            <div class="flex-1"></div>
            @php $unread = $user->unreadNotifications()->count(); @endphp
            <a href="{{ route('notifications.index') }}" class="relative rounded-md p-2 text-gray-600 hover:bg-gray-100"
               aria-label="{{ $unread ? __(':n notifikasi belum dibaca', ['n' => $unread]) : __('Notifikasi') }}">
                <x-ui.icon name="bell" class="size-5" />
                @if ($unread)
                    <span class="absolute -right-0.5 -top-0.5 min-w-4 rounded-full bg-danger-600 px-1 text-center text-[10px] font-semibold leading-4 text-white" aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</span>
                @endif
            </a>
            <a href="{{ route('profile.show') }}" class="hidden text-sm text-gray-700 hover:underline sm:block">{{ $user->name }}</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1 rounded-md px-2 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    <x-ui.icon name="logout" class="size-5" /><span class="hidden sm:inline">{{ __('Keluar') }}</span>
                </button>
            </form>
        </header>

        <main id="main" class="mx-auto w-full max-w-7xl flex-1 px-4 pb-24 pt-6 sm:px-6 lg:pb-8">
            @if (session('status'))
                <x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>
            @endif
            {{ $slot }}
        </main>
    </div>

    {{-- Bottom navigation (mobile) — docs/16 §4 --}}
    <nav class="fixed inset-x-0 bottom-0 z-20 border-t border-gray-200 bg-white lg:hidden" aria-label="{{ __('Navigasi bawah') }}">
        <ul class="grid" style="grid-template-columns: repeat({{ max(count($mobileNav), 1) }}, minmax(0, 1fr))">
            @foreach ($mobileNav as $item)
                @php $active = \App\Support\Navigation::isActive($item); @endphp
                <li><a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                    class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs {{ $active ? 'text-primary-700' : 'text-gray-600' }}">
                    <x-ui.icon :name="$item['icon']" class="size-6" />{{ __($item['label']) }}</a></li>
            @endforeach
        </ul>
    </nav>
    @livewireScripts
</body>
</html>
