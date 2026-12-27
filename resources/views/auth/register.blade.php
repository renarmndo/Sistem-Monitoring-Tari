<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrasi Siswa - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F7F7F8] text-[#18181B] antialiased">
    <div class="min-h-screen flex flex-col items-center justify-center px-4 py-8">
        <div class="w-full max-w-md">
            <nav class="mb-4 text-[13px] text-[#52525B]" aria-label="Breadcrumb">
                <a href="{{ route('public.landing') }}" class="hover:text-[#7A1C40]">Home</a>
                <span class="mx-1.5 text-[#A1A1AA]">&gt;</span>
                <span class="font-medium text-[#18181B]">Registrasi Siswa</span>
            </nav>

            <div class="bg-white border border-[#E4E4E7] rounded-lg p-6 sm:p-8">
                <h1 class="text-xl font-semibold text-[#18181B]">Registrasi akun siswa</h1>
                <p class="mt-1 text-sm text-[#52525B]">Lengkapi data diri untuk mendaftar kelas tari.</p>

                @if (! $registrationOpen)
                    <div class="mt-5 rounded-md border border-[#FDE68A] bg-[#FEF3C7] px-3.5 py-3 text-sm text-[#92400E]">
                        Registrasi siswa sedang ditutup. Silakan hubungi administrator akademi untuk informasi lebih lanjut.
                    </div>
                @else
                    <form method="POST" action="{{ route('register') }}" class="mt-5 space-y-4">
                        @csrf

                        <div>
                            <label for="name" class="block text-sm font-medium text-[#18181B] mb-1.5">
                                Nama lengkap <span class="text-[#B91C1C]">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus class="w-full h-10 rounded-md border border-[#D4D4D8] bg-white px-3 text-sm focus:border-[#7A1C40] focus:outline-none focus:ring-2 focus:ring-[#7A1C40]/15">
                            @error('name')
                                <p class="mt-1 text-xs text-[#B91C1C]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-[#18181B] mb-1.5">
                                Email <span class="text-[#B91C1C]">*</span>
                            </label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required class="w-full h-10 rounded-md border border-[#D4D4D8] bg-white px-3 text-sm focus:border-[#7A1C40] focus:outline-none focus:ring-2 focus:ring-[#7A1C40]/15">
                            @error('email')
                                <p class="mt-1 text-xs text-[#B91C1C]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="phone" class="block text-sm font-medium text-[#18181B] mb-1.5">
                                Nomor telepon <span class="text-[#B91C1C]">*</span>
                            </label>
                            <input id="phone" type="text" name="phone" value="{{ old('phone') }}" required placeholder="081234567890" class="w-full h-10 rounded-md border border-[#D4D4D8] bg-white px-3 text-sm focus:border-[#7A1C40] focus:outline-none focus:ring-2 focus:ring-[#7A1C40]/15">
                            @error('phone')
                                <p class="mt-1 text-xs text-[#B91C1C]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="date_of_birth" class="block text-sm font-medium text-[#18181B] mb-1.5">
                                Tanggal lahir <span class="text-[#B91C1C]">*</span>
                            </label>
                            <input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" required class="w-full h-10 rounded-md border border-[#D4D4D8] bg-white px-3 text-sm focus:border-[#7A1C40] focus:outline-none focus:ring-2 focus:ring-[#7A1C40]/15">
                            @error('date_of_birth')
                                <p class="mt-1 text-xs text-[#B91C1C]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-medium text-[#18181B] mb-1.5">
                                Password <span class="text-[#B91C1C]">*</span>
                            </label>
                            <input id="password" type="password" name="password" required class="w-full h-10 rounded-md border border-[#D4D4D8] bg-white px-3 text-sm focus:border-[#7A1C40] focus:outline-none focus:ring-2 focus:ring-[#7A1C40]/15">
                            @error('password')
                                <p class="mt-1 text-xs text-[#B91C1C]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-sm font-medium text-[#18181B] mb-1.5">
                                Konfirmasi password <span class="text-[#B91C1C]">*</span>
                            </label>
                            <input id="password_confirmation" type="password" name="password_confirmation" required class="w-full h-10 rounded-md border border-[#D4D4D8] bg-white px-3 text-sm focus:border-[#7A1C40] focus:outline-none focus:ring-2 focus:ring-[#7A1C40]/15">
                        </div>

                        <button
                            type="submit"
                            class="w-full h-10 rounded-md bg-[#7A1C40] px-5 text-sm font-medium text-white hover:bg-[#5E1531] focus:outline-none focus:ring-2 focus:ring-[#7A1C40]/30 focus:ring-offset-1"
                        >
                            Buat akun siswa
                        </button>
                    </form>
                @endif

                <p class="mt-5 text-center text-sm text-[#52525B]">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" class="font-medium text-[#7A1C40] hover:text-[#5E1531]">Masuk di sini</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
