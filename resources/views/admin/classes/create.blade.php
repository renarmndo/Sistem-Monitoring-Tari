@use('App\Enums\ClassStatus')

@php
    $statusOptions = collect($statuses)->mapWithKeys(fn (ClassStatus $status) => [$status->value => $status->label()])->all();
@endphp

<x-layouts.app
    title="Tambah Kelas"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Kelas', 'url' => route('admin.classes.index')],
        ['label' => 'Tambah Kelas'],
    ]"
>
    <div class="mx-auto max-w-3xl">
        <x-page-header
            title="Tambah Kelas"
            description="Buat kelas tari baru, tentukan kategori, guru pengajar, dan kapasitas maksimal."
        />

        <x-card>
        <form method="POST" action="{{ route('admin.classes.store') }}" class="space-y-4">
            @csrf

            <x-form.input name="name" label="Nama kelas" required autofocus placeholder="Contoh: Ballet Kids Pemula" />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.select
                    name="category_id"
                    label="Kategori"
                    :options="$categories"
                    placeholder="Pilih kategori"
                    required
                />

                <x-form.select
                    name="teacher_id"
                    label="Guru pengajar"
                    :options="$teachers"
                    placeholder="Pilih guru pengajar"
                    required
                />
            </div>

            <x-form.textarea
                name="description"
                label="Deskripsi kelas"
                rows="4"
                required
                placeholder="Jelaskan materi pembelajaran, tingkat kelas, dan kebutuhan latihan..."
            />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input
                    name="capacity"
                    type="number"
                    label="Kapasitas maksimal"
                    value="15"
                    min="1"
                    max="500"
                    required
                    class="tabular-nums"
                />

                <x-form.select
                    name="status"
                    label="Status kelas"
                    :options="$statusOptions"
                    :selected="ClassStatus::Open->value"
                    required
                />
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-line pt-4">
                <x-button :href="route('admin.classes.index')" variant="secondary">Batal</x-button>
                <x-button type="submit" variant="primary">Simpan Kelas</x-button>
            </div>
        </form>
        </x-card>
    </div>
</x-layouts.app>
