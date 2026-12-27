<x-layouts.guest
    title="Masuk"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('public.landing')],
        ['label' => 'Masuk'],
    ]"
>
    <h1 class="text-xl font-semibold text-ink">Masuk ke akun Anda</h1>
    <p class="mt-1 text-sm text-ink-2">Gunakan email dan password yang terdaftar.</p>

    @if (session('success'))
        <div class="mt-4 rounded-md border border-success-border bg-success-bg px-3.5 py-2.5 text-sm text-success-text">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mt-4 rounded-md border border-danger-border bg-danger-bg px-3.5 py-2.5 text-sm text-danger-text">
            {{ session('error') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-5 space-y-4">
        @csrf

        <x-form.input
            name="email"
            type="email"
            label="Email"
            size="lg"
            required
            autofocus
            autocomplete="email"
            placeholder="nama@email.com"
        />

        <x-form.input
            name="password"
            type="password"
            label="Password"
            size="lg"
            required
            autocomplete="current-password"
        />

        <label class="inline-flex items-center gap-2 text-sm text-ink-2 cursor-pointer">
            <input
                type="checkbox"
                name="remember"
                value="1"
                @checked(old('remember'))
                class="h-4 w-4 rounded border-line-strong text-brand focus:ring-brand"
            >
            <span>Ingat saya</span>
        </label>

        <x-button type="submit" variant="primary" size="lg" class="w-full">
            Masuk
        </x-button>
    </form>

    <p class="mt-5 text-center text-sm text-ink-2">
        Belum punya akun siswa?
        <a href="{{ route('register') }}" class="font-medium text-brand hover:text-brand-hover">
            Daftar di sini
        </a>
    </p>
</x-layouts.guest>
