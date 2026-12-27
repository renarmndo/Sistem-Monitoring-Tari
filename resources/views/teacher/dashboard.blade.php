<x-layouts.app
    title="Dashboard Guru"
    :breadcrumbs="[['label' => 'Home']]"
>
    <x-page-header
        title="Dashboard Guru"
        description="Ringkasan kelas yang diampu dan jadwal mengajar."
    />

    <x-card title="Selamat datang">
        <p class="text-sm text-ink-2">
            Halo, <span class="font-medium text-ink">{{ auth()->user()->name }}</span>. Ringkasan jadwal mengajar dan daftar kelas akan dilengkapi pada Fase 10.
        </p>
    </x-card>
</x-layouts.app>
