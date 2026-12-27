<x-layouts.app
    title="Tambah Guru"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Guru', 'url' => route('admin.teachers.index')],
        ['label' => 'Tambah Guru'],
    ]"
>
    <div class="mx-auto max-w-3xl">
        <x-page-header
            title="Tambah Guru"
            description="Buat akun guru baru untuk ditugaskan pada kelas tari."
        />

        <x-card>
        <form method="POST" action="{{ route('admin.teachers.store') }}" class="space-y-4">
            @csrf

            <x-form.input name="name" label="Nama lengkap" required autofocus />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input name="email" type="email" label="Email" required />
                <x-form.input name="phone" label="Nomor telepon" placeholder="081234567890" class="tabular-nums" />
            </div>

            <x-form.input name="specialization" label="Spesialisasi tari" placeholder="Contoh: Ballet Klasik, Hip-Hop" />

            <x-form.textarea name="bio" label="Biografi singkat" rows="3" placeholder="Pengalaman mengajar guru..." />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input name="password" type="password" label="Password awal" required hint="Minimal 8 karakter." />
                <x-form.input name="password_confirmation" type="password" label="Konfirmasi password" required />
            </div>

            <div class="space-y-3 border-t border-line pt-4">
                <x-form.toggle
                    name="can_input_grades"
                    label="Izinkan input nilai siswa"
                    description="Jika aktif (dan pengaturan global aktif), guru dapat menginput serta mengubah nilai siswa di kelasnya."
                    :checked="true"
                />

                <x-form.toggle
                    name="is_active"
                    label="Status akun aktif"
                    description="Guru dapat langsung login menggunakan email dan password di atas."
                    :checked="true"
                />
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-line pt-4">
                <x-button :href="route('admin.teachers.index')" variant="secondary">Batal</x-button>
                <x-button type="submit" variant="primary">Simpan Guru</x-button>
            </div>
        </form>
        </x-card>
    </div>
</x-layouts.app>
