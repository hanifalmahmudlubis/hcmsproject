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
        <p class="mb-6 text-center text-lg font-semibold text-primary-700">{{ $company->get('name') }}</p>
        {{ $slot }}
    </main>
</body>
</html>
