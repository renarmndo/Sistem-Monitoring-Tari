@props([
    'title' => null,
    'breadcrumbs' => [],
])

@php
    $academyName = $academySettings['academy_name'] ?? config('app.name', 'Akademi Tari');
    $pageTitle = $title ? "{$title} - {$academyName}" : $academyName;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas text-ink antialiased">
    <x-toast />

    <div class="min-h-screen flex flex-col items-center justify-center px-4 py-8">
        <div class="w-full max-w-md">
            @if (! empty($breadcrumbs))
                <div class="mb-4">
                    <x-breadcrumb :items="$breadcrumbs" />
                </div>
            @endif

            <div class="rounded-lg border border-line bg-surface p-6 sm:p-8">
                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>
