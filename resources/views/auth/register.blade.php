<x-layouts.guest
    title="Registrasi Siswa"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('public.landing')],
        ['label' => 'Registrasi Siswa'],
    ]"
>
    <h1 class="text-xl font-semibold text-ink">Registrasi akun siswa</h1>
    <p class="mt-1 text-sm text-ink-2">Lengkapi data diri untuk mendaftar kelas tari.</p>

    @if (! $registrationOpen)
        <div class="mt-5 rounded-md border border-warning-border bg-warning-bg px-3.5 py-3 text-sm text-warning-text">
            Registrasi siswa sedang ditutup. Silakan hubungi administrator akademi untuk informasi lebih lanjut.
        </div>
    @else
        <form method="POST" action="{{ route('register') }}" class="mt-5 space-y-4">
            @csrf

            <x-form.input
                name="name"
                label="Nama lengkap"
                size="lg"
                required
                autofocus
                placeholder="Nama lengkap siswa"
            />

            <x-form.input
                name="email"
                type="email"
                label="Email"
                size="lg"
                required
                placeholder="nama@email.com"
            />

            <x-form.input
                name="phone"
                label="Nomor telepon"
                size="lg"
                required
                placeholder="081234567890"
                hint="Masukkan 10 hingga 15 digit angka tanpa spasi."
                class="tabular-nums"
            />

            <x-form.date
                name="date_of_birth"
                label="Tanggal lahir"
                size="lg"
                required
            />

            <x-form.input
                name="password"
                type="password"
                label="Password"
                size="lg"
                required
                hint="Minimal 8 karakter."
            />

            <x-form.input
                name="password_confirmation"
                type="password"
                label="Konfirmasi password"
                size="lg"
                required
            />

            <x-button type="submit" variant="primary" size="lg" class="w-full">
                Buat akun siswa
            </x-button>
        </form>
    @endif

    <p class="mt-5 text-center text-sm text-ink-2">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-medium text-brand hover:text-brand-hover">
            Masuk di sini
        </a>
    </p>
</x-layouts.guest>
