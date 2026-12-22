@props(['title' => null])
@php $company = app(\App\Support\CompanySettings::class); @endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ $company->get('short_name') }}</title>
    <style>:root { --brand-primary: #{{ preg_replace('/[^0-9a-fA-F]/', '', (string) $company->get('primary_color')) }}; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center px-4 py-12">
    <main class="w-full max-w-sm">
        <div class="mb-6 flex flex-col items-center gap-3 text-center">
            <span class="grid size-12 place-items-center rounded-lg bg-primary-600 text-white"><x-ui.icon name="briefcase" class="size-6" /></span>
            <p class="text-lg font-semibold text-gray-900">{{ $company->get('name') }}</p>
        </div>
        {{ $slot }}
    </main>
</body>
</html>
