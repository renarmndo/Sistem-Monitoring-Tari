<x-layouts.app
    title="Edit Siswa"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Siswa', 'url' => route('admin.students.index')],
        ['label' => 'Edit Siswa'],
    ]"
>
    <div class="mx-auto max-w-3xl">
        <x-page-header
            title="Edit Siswa"
            description="Perbarui biodata dan status akun untuk {{ $student->name }}."
        />

        <x-card>
        <form method="POST" action="{{ route('admin.students.update', $student) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <x-form.input name="name" label="Nama lengkap" :value="$student->name" required />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input name="email" type="email" label="Email" :value="$student->email" required />
                <x-form.input name="phone" label="Nomor telepon" :value="$student->phone" required class="tabular-nums" />
            </div>

            <x-form.date
                name="date_of_birth"
                label="Tanggal lahir"
                :value="$student->studentProfile?->date_of_birth?->toDateString()"
                required
            />

            <x-form.textarea
                name="address"
                label="Alamat"
                :value="$student->studentProfile?->address"
                rows="3"
            />

            <div class="border-t border-line pt-4">
                <x-form.toggle
                    name="is_active"
                    label="Status akun aktif"
                    description="Nonaktifkan jika akun tidak lagi diperbolehkan masuk."
                    :checked="$student->is_active"
                />
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-line pt-4">
                <x-button :href="route('admin.students.index')" variant="secondary">Batal</x-button>
                <x-button type="submit" variant="primary">Simpan Perubahan</x-button>
            </div>
        </form>
        </x-card>
    </div>
</x-layouts.app>
