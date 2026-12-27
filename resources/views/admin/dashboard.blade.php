<x-layouts.app
    title="Dashboard Superadmin"
    :breadcrumbs="[['label' => 'Home']]"
>
    <x-page-header
        title="Dashboard Superadmin"
        description="Ringkasan operasional akademi tari."
    />

    <x-card title="Selamat datang">
        <p class="text-sm text-ink-2">
            Halo, <span class="font-medium text-ink">{{ auth()->user()->name }}</span>. Panel analitik dan antrean verifikasi akan dilengkapi pada Fase 10.
        </p>
    </x-card>
</x-layouts.app>
