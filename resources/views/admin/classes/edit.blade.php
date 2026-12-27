@use('App\Enums\ClassStatus')

@php
    $statusOptions = collect($statuses)->mapWithKeys(fn (ClassStatus $status) => [$status->value => $status->label()])->all();
@endphp

<x-layouts.app
    title="Edit Kelas"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Kelas', 'url' => route('admin.classes.index')],
        ['label' => 'Edit Kelas'],
    ]"
>
    <div class="mx-auto max-w-3xl">
        <x-page-header
            title="Edit Kelas"
            description="Perbarui informasi, guru pengajar, kapasitas, atau status kelas {{ $danceClass->name }}."
        />

        <x-card>
        <form method="POST" action="{{ route('admin.classes.update', $danceClass) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <x-form.input name="name" label="Nama kelas" :value="$danceClass->name" required />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.select
                    name="category_id"
                    label="Kategori"
                    :options="$categories"
                    :selected="$danceClass->category_id"
                    required
                />

                <x-form.select
                    name="teacher_id"
                    label="Guru pengajar"
                    :options="$teachers"
                    :selected="$danceClass->teacher_id"
                    required
                />
            </div>

            <x-form.textarea
                name="description"
                label="Deskripsi kelas"
                :value="$danceClass->description"
                rows="4"
                required
            />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input
                    name="capacity"
                    type="number"
                    label="Kapasitas maksimal"
                    :value="$danceClass->capacity"
                    :min="max(1, (int) $danceClass->approved_enrollments_count)"
                    max="500"
                    required
                    :hint="'Saat ini terisi '.$danceClass->approved_enrollments_count.' siswa aktif.'"
                    class="tabular-nums"
                />

                <x-form.select
                    name="status"
                    label="Status kelas"
                    :options="$statusOptions"
                    :selected="$danceClass->status->value"
                    required
                />
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-line pt-4">
                <x-button :href="route('admin.classes.index')" variant="secondary">Batal</x-button>
                <x-button type="submit" variant="primary">Simpan Perubahan</x-button>
            </div>
        </form>
        </x-card>
    </div>
</x-layouts.app>
