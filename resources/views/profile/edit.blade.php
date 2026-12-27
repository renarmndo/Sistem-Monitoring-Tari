@php
    $homeUrl = route($user->role->dashboardRoute());
@endphp

<x-layouts.app
    title="Profil Saya"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => $homeUrl],
        ['label' => 'Profil Saya'],
    ]"
>
    <x-page-header
        title="Profil Saya"
        description="Kelola informasi pribadi dan keamanan password akun Anda."
    />

    <div class="grid gap-5 lg:grid-cols-12 items-stretch">
        {{-- Kolom Kiri: Informasi Pribadi --}}
        <div class="lg:col-span-7">
            <x-card title="Informasi Pribadi" description="Perbarui data diri dan foto profil yang tampil pada panel sistem." class="h-full">
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="flex flex-col gap-4 rounded-lg border border-line bg-[#FAFAFA] p-4 sm:flex-row sm:items-center">
                        @if ($user->avatar_path)
                            <img
                                src="{{ asset('storage/'.$user->avatar_path) }}"
                                alt="Foto profil {{ $user->name }}"
                                class="h-16 w-16 shrink-0 rounded-lg border border-line object-cover"
                            >
                        @else
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-lg border border-line bg-brand-tint text-lg font-semibold text-brand">
                                {{ strtoupper(mb_substr($user->name, 0, 2)) }}
                            </div>
                        @endif

                        <div class="min-w-0 flex-1">
                            <x-form.label for="avatar">Foto profil (opsional)</x-form.label>
                            <input
                                id="avatar"
                                type="file"
                                name="avatar"
                                accept="image/*"
                                class="block w-full text-xs text-ink-2 file:mr-3 file:rounded-md file:border file:border-line-strong file:bg-surface file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-ink hover:file:bg-neutral-bg"
                            >
                            <p class="mt-1 text-xs text-ink-3">Format JPG, PNG, atau WEBP maksimal 2 MB.</p>
                            <x-form.error name="avatar" />
                        </div>
                    </div>

                    <x-form.input name="name" label="Nama lengkap" :value="$user->name" required />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-form.input
                            name="email_display"
                            label="Email"
                            :value="$user->email"
                            readonly
                            hint="Email akun tidak dapat diubah sendiri."
                        />

                        <x-form.input
                            name="phone"
                            label="Nomor telepon"
                            :value="$user->phone"
                            :required="$user->isStudent()"
                            class="tabular-nums"
                        />
                    </div>

                    @if ($user->isStudent())
                        <x-form.date
                            name="date_of_birth"
                            label="Tanggal lahir"
                            :value="$user->studentProfile?->date_of_birth?->toDateString()"
                            required
                        />

                        <x-form.textarea
                            name="address"
                            label="Alamat"
                            :value="$user->studentProfile?->address"
                            rows="3"
                        />
                    @endif

                    @if ($user->isTeacher())
                        <x-form.input
                            name="specialization"
                            label="Spesialisasi tari"
                            :value="$user->teacherProfile?->specialization"
                        />

                        <x-form.textarea
                            name="bio"
                            label="Biografi singkat"
                            :value="$user->teacherProfile?->bio"
                            rows="3"
                        />
                    @endif

                    <div class="flex items-center justify-end gap-2 border-t border-line pt-4">
                        <x-button type="submit" variant="primary">Simpan Profil</x-button>
                    </div>
                </form>
            </x-card>
        </div>

        {{-- Kolom Kanan: Ringkasan Akun + Keamanan Akun --}}
        <div class="flex flex-col gap-5 lg:col-span-5">
            <x-card title="Ringkasan Akun">
                <dl class="divide-y divide-line text-sm">
                    <div class="flex items-center justify-between gap-3 py-2.5 first:pt-0">
                        <dt class="text-xs text-ink-3">Peran Akun</dt>
                        <dd>
                            <x-badge variant="brand">{{ $user->role->label() }}</x-badge>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-2.5">
                        <dt class="text-xs text-ink-3">Status Akun</dt>
                        <dd>
                            <x-badge :variant="$user->is_active ? 'success' : 'neutral'">
                                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </x-badge>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-2.5 last:pb-0">
                        <dt class="text-xs text-ink-3">Bergabung Sejak</dt>
                        <dd class="font-medium text-ink tabular-nums">{{ $user->created_at?->format('d/m/Y') ?? '-' }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card title="Keamanan Akun" description="Gunakan password minimal 8 karakter yang sulit ditebak." class="flex-1">
                <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <x-form.input
                        name="current_password"
                        type="password"
                        label="Password saat ini"
                        required
                        autocomplete="current-password"
                        bag="passwordUpdate"
                    />

                    <x-form.input
                        name="password"
                        type="password"
                        label="Password baru"
                        required
                        autocomplete="new-password"
                        hint="Minimal 8 karakter."
                        bag="passwordUpdate"
                    />

                    <x-form.input
                        name="password_confirmation"
                        type="password"
                        label="Konfirmasi password baru"
                        required
                        autocomplete="new-password"
                        bag="passwordUpdate"
                    />

                    <div class="flex items-center justify-end gap-2 border-t border-line pt-4">
                        <x-button type="submit" variant="primary">Ubah Password</x-button>
                    </div>
                </form>
            </x-card>
        </div>
    </div>
</x-layouts.app>
