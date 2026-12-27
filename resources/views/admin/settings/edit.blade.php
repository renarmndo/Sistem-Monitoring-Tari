<x-layouts.app
    title="Pengaturan Sistem"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Pengaturan Sistem'],
    ]"
>
    <x-page-header
        title="Pengaturan Sistem"
        description="Kelola identitas akademi, periode operasional aktif, dan kebijakan akses pengguna."
    />

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="grid gap-5 lg:grid-cols-12 items-stretch">
        @csrf
        @method('PUT')

        {{-- Kolom Kiri: Identitas Akademi --}}
        <div class="lg:col-span-7">
            <x-card title="Identitas Akademi" description="Informasi ini ditampilkan pada Landing Page, sidebar, dan header cetak laporan." class="h-full">
                <div class="space-y-4">
                    <div class="flex flex-col gap-4 rounded-lg border border-line bg-[#FAFAFA] p-4 sm:flex-row sm:items-center">
                        @if (! empty($settings['academy_logo']))
                            <img
                                src="{{ asset('storage/'.$settings['academy_logo']) }}"
                                alt="Logo akademi"
                                class="h-14 w-14 shrink-0 rounded-lg border border-line object-cover"
                            >
                        @else
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg bg-brand text-base font-semibold text-white">
                                {{ strtoupper(mb_substr((string) ($settings['academy_name'] ?? 'AT'), 0, 2)) }}
                            </div>
                        @endif

                        <div class="min-w-0 flex-1">
                            <x-form.label for="academy_logo">Logo akademi (opsional)</x-form.label>
                            <input
                                id="academy_logo"
                                type="file"
                                name="academy_logo"
                                accept="image/*"
                                class="block w-full text-xs text-ink-2 file:mr-3 file:rounded-md file:border file:border-line-strong file:bg-surface file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-ink hover:file:bg-neutral-bg"
                            >
                            <p class="mt-1 text-xs text-ink-3">Format gambar maksimal 2 MB.</p>
                            <x-form.error name="academy_logo" />
                        </div>
                    </div>

                    <x-form.input name="academy_name" label="Nama akademi" :value="$settings['academy_name'] ?? ''" required />

                    <x-form.input name="academy_tagline" label="Tagline utama" :value="$settings['academy_tagline'] ?? ''" required />

                    <x-form.textarea name="academy_description" label="Deskripsi singkat" :value="$settings['academy_description'] ?? ''" rows="3" />

                    <x-form.textarea name="academy_address" label="Alamat studio" :value="$settings['academy_address'] ?? ''" rows="2" />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-form.input name="academy_email" type="email" label="Email kontak" :value="$settings['academy_email'] ?? ''" />
                        <x-form.input name="academy_phone" label="Nomor telepon / WhatsApp" :value="$settings['academy_phone'] ?? ''" class="tabular-nums" />
                    </div>

                    <x-form.input name="academy_hours" label="Jam operasional" :value="$settings['academy_hours'] ?? ''" />
                </div>
            </x-card>
        </div>

        {{-- Kolom Kanan: Operasional + Kebijakan Akses --}}
        <div class="flex flex-col gap-5 lg:col-span-5">
            <x-card title="Operasional" description="Digunakan sebagai nilai bawaan saat membuat jadwal dan penilaian baru.">
                <x-form.input
                    name="active_period"
                    label="Periode aktif"
                    :value="$settings['active_period'] ?? ''"
                    required
                    placeholder="Contoh: Semester Ganjil 2026/2027"
                />
            </x-card>

            <x-card title="Kebijakan Akses" description="Perubahan kebijakan langsung berlaku pada seluruh sesi pengguna." class="flex-1">
                <div class="space-y-4">
                    <x-form.toggle
                        name="allow_teacher_grading"
                        label="Izinkan guru menginput nilai siswa"
                        description="Jika dinonaktifkan, seluruh guru tidak dapat menginput atau mengubah skor nilai (hanya catatan evaluasi). Penginputan skor hanya dapat dilakukan Superadmin."
                        :checked="filter_var($settings['allow_teacher_grading'] ?? '1', FILTER_VALIDATE_BOOLEAN)"
                    />

                    <div class="border-t border-line pt-4">
                        <x-form.toggle
                            name="allow_student_registration"
                            label="Buka registrasi siswa publik"
                            description="Jika dinonaktifkan, formulir registrasi mandiri di halaman /register ditutup sementara dan pembuatan akun siswa hanya melalui Superadmin."
                            :checked="filter_var($settings['allow_student_registration'] ?? '1', FILTER_VALIDATE_BOOLEAN)"
                        />
                    </div>
                </div>
            </x-card>

            <div class="flex items-center justify-end gap-2 rounded-lg border border-line bg-surface px-4 py-3">
                <x-button type="submit" variant="primary" size="md">Simpan Pengaturan</x-button>
            </div>
        </div>
    </form>
</x-layouts.app>
