@props([
    'title' => null,
    'breadcrumbs' => [],
])

@php
    use App\Support\Navigation;
    use Illuminate\Support\Facades\Route;

    $user = auth()->user();
    $navGroups = Navigation::for($user);
    $academyName = $academySettings['academy_name'] ?? config('app.name', 'Akademi Tari');
    $pageTitle = $title ? "{$title} - {$academyName}" : $academyName;
    $profileUrl = Route::has('profile.edit') ? route('profile.edit') : '#';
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
    <div
        x-data="{
            sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false',
            mobileOpen: false,
            toggleSidebar() {
                if (window.innerWidth >= 1024) {
                    this.sidebarOpen = !this.sidebarOpen;
                    localStorage.setItem('sidebarOpen', this.sidebarOpen);
                } else {
                    this.mobileOpen = !this.mobileOpen;
                }
            }
        }"
        x-on:keydown.escape.window="mobileOpen = false"
        class="min-h-screen"
    >
        {{-- Mobile Drawer Backdrop --}}
        <div
            x-show="mobileOpen"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="mobileOpen = false"
            x-cloak
            class="fixed inset-0 z-30 bg-zinc-900/40 lg:hidden"
            data-print-hide
            aria-hidden="true"
        ></div>

        {{-- Fixed Sidebar --}}
        <aside
            :class="[
                mobileOpen ? 'translate-x-0' : '-translate-x-full',
                sidebarOpen ? 'lg:translate-x-0' : 'lg:-translate-x-full'
            ]"
            class="fixed inset-y-0 left-0 z-40 flex w-60 flex-col border-r border-line bg-surface transition-transform duration-200 ease-out"
            data-print-hide
            aria-label="Navigasi utama"
        >
            {{-- Brand Header --}}
            <div class="flex h-14 shrink-0 items-center justify-between border-b border-line px-3">
                <a href="{{ $user ? route($user->role->dashboardRoute()) : route('public.landing') }}" class="flex items-center gap-2 min-w-0">
                    @if (! empty($academySettings['academy_logo']))
                        <img
                            src="{{ asset('storage/'.$academySettings['academy_logo']) }}"
                            alt="{{ $academyName }}"
                            class="h-7 w-7 shrink-0 rounded-md border border-line object-cover"
                        >
                    @else
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-brand text-xs font-semibold text-white">
                            {{ strtoupper(mb_substr($academyName, 0, 2)) }}
                        </span>
                    @endif
                    <span class="truncate text-sm font-semibold text-ink">{{ $academyName }}</span>
                </a>

                <button
                    type="button"
                    @click="mobileOpen = false"
                    class="rounded-md p-1 text-ink-3 hover:bg-neutral-bg hover:text-ink lg:hidden cursor-pointer"
                    aria-label="Tutup menu"
                >
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>

            {{-- Tight Child Padding Navigation --}}
            <nav class="flex-1 overflow-y-auto px-2 py-2.5">
                @foreach ($navGroups as $groupIndex => $group)
                    @if (! empty($group['group']))
                        <p @class([
                            'px-2.5 pb-1 text-[11px] font-medium text-ink-3',
                            'pt-1' => $groupIndex === 0,
                            'pt-3' => $groupIndex > 0,
                        ])>
                            {{ $group['group'] }}
                        </p>
                    @endif

                    <ul class="space-y-0.5">
                        @foreach ($group['items'] as $item)
                            <li>
                                <a
                                    href="{{ $item['url'] }}"
                                    @click="mobileOpen = false"
                                    @class([
                                        'flex items-center justify-between gap-2 rounded-md px-2.5 py-2 text-sm transition-colors',
                                        'bg-brand-tint text-brand font-medium' => $item['active'],
                                        'text-ink-2 hover:bg-neutral-bg hover:text-ink' => ! $item['active'],
                                    ])
                                >
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <x-icon :name="$item['icon']" class="w-4 h-4 shrink-0" />
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </span>

                                    @if (! empty($item['badge']))
                                        <span class="text-xs font-medium text-warning-text tabular-nums">{{ $item['badge'] }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </nav>

            {{-- Bottom Sidebar Actions --}}
            @if ($user)
                <div class="shrink-0 border-t border-line p-2 space-y-0.5">
                    @if ($user->isSuperadmin())
                        <a
                            href="{{ $profileUrl }}"
                            @class([
                                'flex items-center gap-2.5 rounded-md px-2.5 py-2 text-sm transition-colors',
                                'bg-brand-tint text-brand font-medium' => request()->routeIs('profile.*'),
                                'text-ink-2 hover:bg-neutral-bg hover:text-ink' => ! request()->routeIs('profile.*'),
                            ])
                        >
                            <x-icon name="user" class="w-4 h-4 shrink-0" />
                            <span>Profil Saya</span>
                        </a>
                    @endif

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="flex w-full items-center gap-2.5 rounded-md px-2.5 py-2 text-sm text-ink-2 transition-colors hover:bg-neutral-bg hover:text-ink cursor-pointer"
                        >
                            <x-icon name="log-out" class="w-4 h-4 shrink-0" />
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            @endif
        </aside>

        {{-- Main Shell Area --}}
        <div
            :class="sidebarOpen ? 'lg:pl-60' : 'lg:pl-0'"
            class="min-h-screen transition-[padding] duration-200 ease-out"
        >
            {{-- Sticky Topbar --}}
            <header
                class="sticky top-0 z-20 flex h-14 items-center justify-between gap-3 border-b border-line bg-surface px-3 sm:px-4 lg:px-5"
                data-print-hide
            >
                <div class="flex items-center min-w-0">
                    <button
                        type="button"
                        @click="toggleSidebar()"
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-ink-2 hover:bg-neutral-bg hover:text-ink focus:outline-none focus:ring-2 focus:ring-brand/30 cursor-pointer"
                        aria-label="Toggle navigasi"
                    >
                        <x-icon name="menu" class="w-[18px] h-[18px]" />
                    </button>

                    @if (! empty($breadcrumbs))
                        <span class="mx-2 h-4 w-px shrink-0 bg-line" aria-hidden="true"></span>
                        <x-breadcrumb :items="$breadcrumbs" />
                    @endif
                </div>

                @if ($user)
                    <div x-data="{ menuOpen: false }" class="relative shrink-0">
                        <button
                            type="button"
                            @click="menuOpen = !menuOpen"
                            @click.outside="menuOpen = false"
                            class="inline-flex h-8 items-center gap-1.5 rounded-md px-2 text-sm text-ink hover:bg-neutral-bg focus:outline-none focus:ring-2 focus:ring-brand/30 cursor-pointer"
                        >
                            <span class="max-w-[120px] sm:max-w-[180px] truncate font-medium">{{ $user->name }}</span>
                            <span class="hidden sm:inline text-xs text-ink-3">&middot; {{ $user->role->label() }}</span>
                            <x-icon name="chevron-down" class="w-3.5 h-3.5 text-ink-3" />
                        </button>

                        <div
                            x-show="menuOpen"
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="opacity-0 scale-95"
                            x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            x-cloak
                            class="absolute right-0 mt-1.5 w-44 rounded-lg border border-line bg-surface p-1 shadow-sm"
                        >
                            <div class="border-b border-line px-2.5 py-1.5 sm:hidden">
                                <p class="truncate text-xs font-medium text-ink">{{ $user->name }}</p>
                                <p class="text-[11px] text-ink-3">{{ $user->role->label() }}</p>
                            </div>

                            <a
                                href="{{ $profileUrl }}"
                                class="block rounded-md px-2.5 py-1.5 text-sm text-ink-2 hover:bg-neutral-bg hover:text-ink"
                            >
                                Profil Saya
                            </a>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="block w-full rounded-md px-2.5 py-1.5 text-left text-sm text-ink-2 hover:bg-neutral-bg hover:text-ink cursor-pointer"
                                >
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                @endif
            </header>

            {{-- Toast Notification --}}
            <x-toast />

            {{-- Main Content --}}
            <main class="w-full px-3 py-4 sm:px-4 lg:px-5">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
