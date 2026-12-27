<x-layouts.app
    title="Design System Styleguide"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('public.landing')],
        ['label' => 'Design System'],
        ['label' => 'Styleguide QA'],
    ]"
>
    <x-page-header
        title="Design System Styleguide (Dev Only)"
        description="Halaman verifikasi visual untuk komponen UI sesuai design.md."
    >
        <x-slot:actions>
            <x-button variant="secondary" @click="$dispatch('open-modal', 'demo-form-modal')">
                Buka Form Modal
            </x-button>
            <x-button variant="danger-outline" @click="$dispatch('open-modal', 'demo-confirm-modal')">
                Buka Confirm Modal
            </x-button>
            <x-button variant="primary">Aksi Utama</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <x-kpi-card label="Total Siswa" value="128" hint="Aktif semester ini" />
            <x-kpi-card label="Total Guru" value="12" hint="Pengajar aktif" />
            <x-kpi-card label="Kelas Aktif" value="18" hint="3 kategori program" />
            <x-kpi-card label="Pendaftaran Menunggu" value="5" hint="Perlu verifikasi segera" />
        </div>

        {{-- Buttons & Badges --}}
        <div class="grid gap-4 lg:grid-cols-2">
            <x-card title="Sistem Tombol">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-button variant="primary">Primary</x-button>
                        <x-button variant="secondary">Secondary</x-button>
                        <x-button variant="success">Setujui</x-button>
                        <x-button variant="danger">Hapus</x-button>
                        <x-button variant="danger-outline">Tolak</x-button>
                        <x-button variant="ghost">Reset</x-button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-button variant="primary" size="sm">Ukuran sm (32px)</x-button>
                        <x-button variant="primary" size="md">Ukuran md (36px)</x-button>
                        <x-button variant="primary" size="lg">Ukuran lg (40px)</x-button>
                        <x-button variant="primary" disabled>Disabled</x-button>
                    </div>
                </div>
            </x-card>

            <x-card title="Badge Status">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="warning">Menunggu</x-badge>
                    <x-badge variant="success">Disetujui</x-badge>
                    <x-badge variant="danger">Ditolak</x-badge>
                    <x-badge variant="neutral">Ditutup</x-badge>
                    <x-badge variant="brand">Kids</x-badge>
                </div>
            </x-card>
        </div>

        {{-- Filter Bar & Table --}}
        <x-table>
            <x-slot:toolbar>
                <x-filter-bar search-placeholder="Cari nama kelas atau siswa...">
                    <select name="status" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <option value="">Semua status</option>
                        <option value="pending" @selected(request('status') === 'pending')>Menunggu</option>
                        <option value="approved" @selected(request('status') === 'approved')>Disetujui</option>
                    </select>
                </x-filter-bar>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th class="px-4 py-2.5">Nama Kelas</th>
                    <th class="px-4 py-2.5">Kategori</th>
                    <th class="px-4 py-2.5">Jadwal</th>
                    <th class="px-4 py-2.5 text-right">Kuota</th>
                    <th class="px-4 py-2.5">Status</th>
                    <th class="px-4 py-2.5 text-right">Aksi</th>
                </tr>
            </x-slot:head>

            <tr class="hover:bg-[#FAFAFA]">
                <td class="px-4 py-3 font-medium">Ballet Kids Pemula</td>
                <td class="px-4 py-3"><x-badge variant="brand">Kids</x-badge></td>
                <td class="px-4 py-3 text-ink-2 tabular-nums">Senin, 15:00 - 16:30</td>
                <td class="px-4 py-3 text-right tabular-nums">8 / 12</td>
                <td class="px-4 py-3"><x-badge variant="success">Dibuka</x-badge></td>
                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                    <x-button variant="secondary" size="sm">Detail</x-button>
                    <x-button variant="secondary" size="sm">Edit</x-button>
                    <x-button variant="danger-outline" size="sm" @click="$dispatch('open-modal', 'demo-confirm-modal')">Hapus</x-button>
                </td>
            </tr>
            <tr class="hover:bg-[#FAFAFA]">
                <td class="px-4 py-3 font-medium">Hip-Hop Teen</td>
                <td class="px-4 py-3"><x-badge variant="brand">Teen</x-badge></td>
                <td class="px-4 py-3 text-ink-2 tabular-nums">Selasa, 17:00 - 18:30</td>
                <td class="px-4 py-3 text-right tabular-nums">15 / 15</td>
                <td class="px-4 py-3"><x-badge variant="warning">Penuh</x-badge></td>
                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                    <x-button variant="secondary" size="sm">Detail</x-button>
                    <x-button variant="secondary" size="sm">Edit</x-button>
                </td>
            </tr>
        </x-table>

        {{-- Form Controls --}}
        <x-card title="Komponen Form" class="max-w-2xl">
            <div class="space-y-4">
                <x-form.input name="demo_name" label="Nama kelas" required placeholder="Contoh: Ballet Kids Pemula" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.select name="demo_category" label="Kategori" required placeholder="Pilih kategori" :options="['kids' => 'Kids', 'teen' => 'Teen', 'adult' => 'Adult']" />
                    <x-form.date name="demo_date" label="Tanggal penilaian" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.time name="demo_start" label="Jam mulai" value="09:00" />
                    <x-form.time name="demo_end" label="Jam selesai" value="10:30" />
                </div>
                <x-form.textarea name="demo_notes" label="Catatan evaluasi" placeholder="Tuliskan catatan perkembangan siswa..." />
                <x-form.toggle name="demo_toggle" label="Izinkan guru menginput nilai" description="Aktifkan agar guru dapat memasukkan nilai langsung di panel guru." :checked="true" />
            </div>
        </x-card>

        {{-- Empty State --}}
        <x-card :padded="false">
            <x-empty-state message="Belum ada jadwal kelas untuk periode ini.">
                <x-slot:action>
                    <x-button variant="primary">Tambah Jadwal</x-button>
                </x-slot:action>
            </x-empty-state>
        </x-card>
    </div>

    {{-- Demo Form Modal --}}
    <x-modal name="demo-form-modal" title="Tambah Kategori" max-width="lg">
        <div class="space-y-4">
            <x-form.input name="modal_name" label="Nama kategori" required placeholder="Contoh: Kids" />
            <x-form.input name="modal_age" label="Rentang usia" placeholder="5–12 tahun" />
            <x-form.textarea name="modal_desc" label="Deskripsi" rows="3" />
        </div>
        <x-slot:footer>
            <x-button variant="secondary" @click="$dispatch('close-modal', 'demo-form-modal')">Batal</x-button>
            <x-button variant="primary" @click="$dispatch('close-modal', 'demo-form-modal')">Simpan Kategori</x-button>
        </x-slot:footer>
    </x-modal>

    {{-- Demo Confirm Modal --}}
    <x-confirm-modal
        name="demo-confirm-modal"
        title="Hapus data?"
        message="Tindakan ini akan menghapus data terpilih secara permanen. Pastikan data tidak lagi digunakan."
        action="#"
        method="POST"
        confirm-label="Hapus Data"
        confirm-variant="danger"
    />
</x-layouts.app>
