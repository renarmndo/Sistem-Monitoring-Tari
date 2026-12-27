@props([
    'title' => null,
])

@php
    $academyName = $academySettings['academy_name'] ?? config('app.name', 'Akademi Tari');
    $pageTitle = $title ? "{$title} - {$academyName}" : $academyName;
    $user = auth()->user();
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
<body class="bg-surface text-ink antialiased">
    <header class="sticky top-0 z-30 h-16 border-b border-line bg-surface/95 backdrop-blur-xs">
        <div class="mx-auto flex h-full max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ route('public.landing') }}" class="flex items-center gap-2.5 min-w-0">
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-brand text-xs font-semibold text-white">
                    {{ strtoupper(mb_substr($academyName, 0, 2)) }}
                </span>
                <span class="truncate text-sm font-semibold text-ink sm:text-base">{{ $academyName }}</span>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm text-ink-2">
                <a href="{{ route('public.landing') }}#program" class="hover:text-ink transition-colors">Program</a>
                <a href="{{ route('public.landing') }}#kelas" class="hover:text-ink transition-colors">Daftar Kelas</a>
                <a href="{{ route('public.landing') }}#tentang" class="hover:text-ink transition-colors">Tentang</a>
            </nav>

            <div class="flex items-center gap-2 shrink-0">
                @if ($user)
                    <x-button :href="route($user->role->dashboardRoute())" variant="primary" size="md">
                        Dashboard
                    </x-button>
                @else
                    <x-button :href="route('login')" variant="secondary" size="md">
                        Masuk
                    </x-button>
                    <x-button :href="route('register')" variant="primary" size="md">
                        Daftar Siswa
                    </x-button>
                @endif
            </div>
        </div>
    </header>

    <main>
        {{ $slot }}
    </main>

    <footer id="tentang" class="border-t border-line bg-canvas">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:px-6 md:grid-cols-3">
            <div>
                <p class="text-sm font-semibold text-ink">{{ $academyName }}</p>
                <p class="mt-2 text-sm text-ink-2 leading-6">
                    {{ $academySettings['academy_description'] ?? '' }}
                </p>
            </div>

            <div>
                <p class="text-sm font-semibold text-ink">Lokasi &amp; Jam Operasional</p>
                <p class="mt-2 text-sm text-ink-2 leading-6">{{ $academySettings['academy_address'] ?? '-' }}</p>
                <p class="mt-1 text-sm text-ink-3">{{ $academySettings['academy_hours'] ?? '-' }}</p>
            </div>

            <div>
                <p class="text-sm font-semibold text-ink">Kontak</p>
                <p class="mt-2 text-sm text-ink-2">{{ $academySettings['academy_email'] ?? '-' }}</p>
                <p class="mt-1 text-sm text-ink-2 tabular-nums">{{ $academySettings['academy_phone'] ?? '-' }}</p>
            </div>
        </div>

        <div class="border-t border-line">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 text-xs text-ink-3 sm:px-6">
                <p>&copy; {{ now()->year }} {{ $academyName }}. Seluruh hak cipta dilindungi.</p>
                <p>Sistem Monitoring Akademi Tari</p>
            </div>
        </div>
    </footer>
</body>
</html>
