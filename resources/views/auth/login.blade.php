<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F7F7F8] text-[#18181B] antialiased">
    <div class="min-h-screen flex flex-col items-center justify-center px-4 py-8">
        <div class="w-full max-w-md">
            <nav class="mb-4 text-[13px] text-[#52525B]" aria-label="Breadcrumb">
                <a href="{{ route('public.landing') }}" class="hover:text-[#7A1C40]">Home</a>
                <span class="mx-1.5 text-[#A1A1AA]">&gt;</span>
                <span class="font-medium text-[#18181B]">Masuk</span>
            </nav>

            <div class="bg-white border border-[#E4E4E7] rounded-lg p-6 sm:p-8">
                <h1 class="text-xl font-semibold text-[#18181B]">Masuk ke akun Anda</h1>
                <p class="mt-1 text-sm text-[#52525B]">Gunakan email dan password yang terdaftar.</p>

                @if (session('success'))
                    <div class="mt-4 rounded-md border border-[#A7F3D0] bg-[#D1FAE5] px-3.5 py-2.5 text-sm text-[#065F46]">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="mt-4 rounded-md border border-[#FECACA] bg-[#FEE2E2] px-3.5 py-2.5 text-sm text-[#991B1B]">
                        {{ session('error') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="mt-5 space-y-4">
                    @csrf

                    <div>
                        <label for="email" class="block text-sm font-medium text-[#18181B] mb-1.5">
                            Email <span class="text-[#B91C1C]">*</span>
                        </label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="email"
                            class="w-full h-10 rounded-md border border-[#D4D4D8] bg-white px-3 text-sm focus:border-[#7A1C40] focus:outline-none focus:ring-2 focus:ring-[#7A1C40]/15"
                        >
                        @error('email')
                            <p class="mt-1 text-xs text-[#B91C1C]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-[#18181B] mb-1.5">
                            Password <span class="text-[#B91C1C]">*</span>
                        </label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            class="w-full h-10 rounded-md border border-[#D4D4D8] bg-white px-3 text-sm focus:border-[#7A1C40] focus:outline-none focus:ring-2 focus:ring-[#7A1C40]/15"
                        >
                        @error('password')
                            <p class="mt-1 text-xs text-[#B91C1C]">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="inline-flex items-center gap-2 text-sm text-[#52525B]">
                        <input type="checkbox" name="remember" value="1" class="rounded border-[#D4D4D8] text-[#7A1C40] focus:ring-[#7A1C40]">
                        <span>Ingat saya</span>
                    </label>

                    <button
                        type="submit"
                        class="w-full h-10 rounded-md bg-[#7A1C40] px-5 text-sm font-medium text-white hover:bg-[#5E1531] focus:outline-none focus:ring-2 focus:ring-[#7A1C40]/30 focus:ring-offset-1"
                    >
                        Masuk
                    </button>
                </form>

                <p class="mt-5 text-center text-sm text-[#52525B]">
                    Belum punya akun siswa?
                    <a href="{{ route('register') }}" class="font-medium text-[#7A1C40] hover:text-[#5E1531]">Daftar di sini</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
