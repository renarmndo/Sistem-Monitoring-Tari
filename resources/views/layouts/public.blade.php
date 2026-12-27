@props([
    'title' => null,
])

@php
    $academyName = $academySettings['academy_name'] ?? config('app.name', 'Akademi Tari');
    $pageTitle = $title ? "{$title} - {$academyName}" : $academyName;
    $user = auth()->user();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface text-ink antialiased overflow-x-hidden">
    <header
        x-data="{
            mobileNavOpen: false,
            scrolled: window.scrollY > 24,
        }"
        x-on:scroll.window="scrolled = window.scrollY > 24"
        x-on:keydown.escape.window="mobileNavOpen = false"
        :class="scrolled ? 'bg-surface/96 shadow-[0_2px_18px_-6px_rgba(24,20,23,0.12)] border-line' : 'bg-surface/90 border-line/80'"
        class="sticky top-0 z-30 border-b backdrop-blur-md transition-all duration-200"
    >
        <div class="mx-auto flex h-14 w-full max-w-[1440px] items-center justify-between gap-3 px-5 sm:h-16 sm:px-8 lg:px-12 xl:px-16">
            <a href="{{ route('public.landing') }}" class="group flex items-center gap-2.5 min-w-0">
                @if (! empty($academySettings['academy_logo']))
                    <img
                        src="{{ asset('storage/'.$academySettings['academy_logo']) }}"
                        alt="{{ $academyName }}"
                        class="h-8 w-8 shrink-0 rounded-md border border-line object-cover transition-transform duration-200 group-hover:scale-[1.04]"
                    >
                @else
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-brand text-xs font-semibold tracking-wide text-white transition-transform duration-200 group-hover:scale-[1.04]">
                        {{ strtoupper(mb_substr($academyName, 0, 2)) }}
                    </span>
                @endif
                <span class="truncate text-sm font-semibold text-ink sm:text-base">{{ $academyName }}</span>
            </a>

            <nav class="hidden md:flex items-center gap-7 text-sm text-ink-2">
                <a href="{{ route('public.landing') }}#program" class="link-sweep py-1 hover:text-ink transition-colors">Program</a>
                <a href="{{ route('public.landing') }}#standar" class="link-sweep py-1 hover:text-ink transition-colors">Alur Belajar</a>
                <a href="{{ route('public.landing') }}#kelas" class="link-sweep py-1 hover:text-ink transition-colors">Daftar Kelas</a>
                <a href="{{ route('public.landing') }}#pengajar" class="link-sweep py-1 hover:text-ink transition-colors">Pengajar</a>
                <a href="{{ route('public.landing') }}#tentang" class="link-sweep py-1 hover:text-ink transition-colors">Kontak</a>
            </nav>

            <div class="flex items-center gap-2 shrink-0">
                <div class="hidden sm:flex items-center gap-2">
                    @if ($user)
                        <x-button :href="route($user->role->dashboardRoute())" variant="primary" size="md" class="tactile-btn">
                            Dashboard
                        </x-button>
                    @else
                        <x-button :href="route('login')" variant="secondary" size="md" class="tactile-btn">
                            Masuk
                        </x-button>
                        <x-button :href="route('register')" variant="primary" size="md" class="tactile-btn">
                            Daftar Siswa
                        </x-button>
                    @endif
                </div>

                @if ($user)
                    <x-button :href="route($user->role->dashboardRoute())" variant="primary" size="sm" class="tactile-btn sm:hidden">
                        Dashboard
                    </x-button>
                @else
                    <x-button :href="route('login')" variant="secondary" size="sm" class="tactile-btn sm:hidden">
                        Masuk
                    </x-button>
                @endif

                <button
                    type="button"
                    @click="mobileNavOpen = !mobileNavOpen"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-line text-ink-2 hover:bg-neutral-bg hover:text-ink md:hidden cursor-pointer tactile-btn"
                    aria-label="Toggle menu navigasi"
                    :aria-expanded="mobileNavOpen"
                >
                    <span x-show="!mobileNavOpen"><x-icon name="menu" class="w-[18px] h-[18px]" /></span>
                    <span x-show="mobileNavOpen" x-cloak><x-icon name="x" class="w-[18px] h-[18px]" /></span>
                </button>
            </div>
        </div>

        {{-- Mobile Responsive Navigation Panel --}}
        <div
            x-show="mobileNavOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            x-cloak
            class="border-t border-line bg-surface px-5 py-3 sm:px-8 md:hidden"
        >
            <nav class="space-y-1">
                <a href="{{ route('public.landing') }}#program" @click="mobileNavOpen = false" class="block rounded-md px-2.5 py-2 text-sm text-ink-2 hover:bg-neutral-bg hover:text-ink">Program</a>
                <a href="{{ route('public.landing') }}#standar" @click="mobileNavOpen = false" class="block rounded-md px-2.5 py-2 text-sm text-ink-2 hover:bg-neutral-bg hover:text-ink">Alur Belajar</a>
                <a href="{{ route('public.landing') }}#kelas" @click="mobileNavOpen = false" class="block rounded-md px-2.5 py-2 text-sm text-ink-2 hover:bg-neutral-bg hover:text-ink">Daftar Kelas</a>
                <a href="{{ route('public.landing') }}#pengajar" @click="mobileNavOpen = false" class="block rounded-md px-2.5 py-2 text-sm text-ink-2 hover:bg-neutral-bg hover:text-ink">Pengajar</a>
                <a href="{{ route('public.landing') }}#tentang" @click="mobileNavOpen = false" class="block rounded-md px-2.5 py-2 text-sm text-ink-2 hover:bg-neutral-bg hover:text-ink">Kontak</a>
            </nav>

            @if (! $user)
                <div class="mt-3 grid grid-cols-2 gap-2 border-t border-line pt-3 sm:hidden">
                    <x-button :href="route('login')" variant="secondary" size="md" class="w-full tactile-btn">
                        Masuk
                    </x-button>
                    <x-button :href="route('register')" variant="primary" size="md" class="w-full tactile-btn">
                        Daftar Siswa
                    </x-button>
                </div>
            @endif
        </div>
    </header>

    <main>
        {{ $slot }}
    </main>

    <footer id="tentang" class="border-t border-white/10 bg-[#151114] text-zinc-300">
        <div class="mx-auto grid w-full max-w-[1440px] gap-8 px-5 py-14 sm:grid-cols-2 sm:px-8 lg:grid-cols-12 lg:px-12 xl:px-16">
            <div class="sm:col-span-2 lg:col-span-5">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-brand text-xs font-semibold text-white">
                        {{ strtoupper(mb_substr($academyName, 0, 2)) }}
                    </span>
                    <p class="text-base font-semibold text-white">{{ $academyName }}</p>
                </div>
                <p class="mt-3.5 max-w-md text-sm text-zinc-400 leading-6">
                    {{ $academySettings['academy_description'] ?? '' }}
                </p>
            </div>

            <div class="lg:col-span-4">
                <p class="text-sm font-semibold text-white">Studio &amp; Jam Operasional</p>
                <p class="mt-3 text-sm text-zinc-400 leading-6">{{ $academySettings['academy_address'] ?? '-' }}</p>
                <p class="mt-1.5 text-sm text-zinc-400">{{ $academySettings['academy_hours'] ?? '-' }}</p>
            </div>

            <div class="lg:col-span-3">
                <p class="text-sm font-semibold text-white">Kontak</p>
                <p class="mt-3 text-sm text-zinc-400">{{ $academySettings['academy_email'] ?? '-' }}</p>
                <p class="mt-1.5 text-sm text-zinc-400 tabular-nums">{{ $academySettings['academy_phone'] ?? '-' }}</p>
            </div>
        </div>

        <div class="border-t border-white/10">
            <div class="mx-auto flex w-full max-w-[1440px] flex-col gap-2 px-5 py-4 text-xs text-zinc-500 sm:flex-row sm:items-center sm:justify-between sm:px-8 lg:px-12 xl:px-16">
                <p>&copy; {{ now()->year }} {{ $academyName }}. Seluruh hak cipta dilindungi.</p>
                <p>Sistem Monitoring Akademi Tari</p>
            </div>
        </div>
    </footer>
</body>
</html>
