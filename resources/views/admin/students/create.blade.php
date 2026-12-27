<x-layouts.app
    title="Tambah Siswa"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Siswa', 'url' => route('admin.students.index')],
        ['label' => 'Tambah Siswa'],
    ]"
>
    <div class="mx-auto max-w-3xl">
        <x-page-header
            title="Tambah Siswa"
            description="Buat akun siswa baru secara manual oleh administrator."
        />

        <x-card>
        <form method="POST" action="{{ route('admin.students.store') }}" class="space-y-4">
            @csrf

            <x-form.input name="name" label="Nama lengkap" required autofocus />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input name="email" type="email" label="Email" required />
                <x-form.input name="phone" label="Nomor telepon" required placeholder="081234567890" class="tabular-nums" />
            </div>

            <x-form.date name="date_of_birth" label="Tanggal lahir" required />

            <x-form.textarea name="address" label="Alamat" rows="3" placeholder="Alamat domisili siswa (opsional)" />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input name="password" type="password" label="Password awal" required hint="Minimal 8 karakter." />
                <x-form.input name="password_confirmation" type="password" label="Konfirmasi password" required />
            </div>

            <div class="border-t border-line pt-4">
                <x-form.toggle
                    name="is_active"
                    label="Status akun aktif"
                    description="Siswa dapat langsung login menggunakan email dan password di atas."
                    :checked="true"
                />
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-line pt-4">
                <x-button :href="route('admin.students.index')" variant="secondary">Batal</x-button>
                <x-button type="submit" variant="primary">Simpan Siswa</x-button>
            </div>
        </form>
        </x-card>
    </div>
</x-layouts.app>
