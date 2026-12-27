<x-layouts.app
    title="Dashboard Siswa"
    :breadcrumbs="[['label' => 'Home']]"
>
    <x-page-header
        title="Dashboard Siswa"
        description="Ringkasan kelas aktif, status pendaftaran, dan jadwal latihan."
    />

    <x-card title="Selamat datang">
        <p class="text-sm text-ink-2">
            Halo, <span class="font-medium text-ink">{{ auth()->user()->name }}</span>. Ringkasan aktivitas pembelajaran akan dilengkapi pada Fase 10.
        </p>
    </x-card>
</x-layouts.app>
