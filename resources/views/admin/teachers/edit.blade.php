<x-layouts.app
    title="Edit Guru"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Guru', 'url' => route('admin.teachers.index')],
        ['label' => 'Edit Guru'],
    ]"
>
    <div class="mx-auto max-w-3xl">
        <x-page-header
            title="Edit Guru"
            description="Perbarui biodata, status akun, dan izin penilaian untuk {{ $teacher->name }}."
        />

        <x-card>
        <form method="POST" action="{{ route('admin.teachers.update', $teacher) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <x-form.input name="name" label="Nama lengkap" :value="$teacher->name" required />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input name="email" type="email" label="Email" :value="$teacher->email" required />
                <x-form.input name="phone" label="Nomor telepon" :value="$teacher->phone" class="tabular-nums" />
            </div>

            <x-form.input
                name="specialization"
                label="Spesialisasi tari"
                :value="$teacher->teacherProfile?->specialization"
            />

            <x-form.textarea
                name="bio"
                label="Biografi singkat"
                :value="$teacher->teacherProfile?->bio"
                rows="3"
            />

            <div class="space-y-3 border-t border-line pt-4">
                <x-form.toggle
                    name="can_input_grades"
                    label="Izinkan input nilai siswa"
                    description="Jika aktif (dan pengaturan global aktif), guru dapat menginput serta mengubah nilai siswa di kelasnya."
                    :checked="$teacher->teacherProfile?->can_input_grades ?? true"
                />

                <x-form.toggle
                    name="is_active"
                    label="Status akun aktif"
                    description="Nonaktifkan jika guru tidak lagi aktif mengajar."
                    :checked="$teacher->is_active"
                />
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-line pt-4">
                <x-button :href="route('admin.teachers.index')" variant="secondary">Batal</x-button>
                <x-button type="submit" variant="primary">Simpan Perubahan</x-button>
            </div>
        </form>
        </x-card>
    </div>
</x-layouts.app>
