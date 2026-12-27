@php
    $passwordErrors = $errors->getBag('resetPassword');
    $hasPasswordErrors = $passwordErrors->isNotEmpty();
    $oldResetUserId = $hasPasswordErrors ? old('reset_user_id') : null;
    $oldResetUserName = $hasPasswordErrors ? old('reset_user_name', '') : '';
    $initialResetAction = $oldResetUserId ? route('admin.teachers.password', $oldResetUserId) : '';
@endphp

<x-layouts.app
    title="Manajemen Guru"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Guru'],
    ]"
>
    <div
        x-data="{
            resetUserId: @js($oldResetUserId),
            resetUserName: @js($oldResetUserName),
            resetAction: @js($initialResetAction),
            openReset(teacher) {
                this.resetUserId = teacher.id;
                this.resetUserName = teacher.name;
                this.resetAction = teacher.reset_url;
                this.$dispatch('open-modal', 'reset-teacher-password');
            }
        }"
    >
        <x-page-header
            title="Manajemen Guru"
            description="Kelola akun guru pengajar, status aktif, dan hak akses penilaian siswa."
        >
            <x-slot:actions>
                <x-button :href="route('admin.teachers.create')" variant="primary">Tambah Guru</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table>
            <x-slot:toolbar>
                <x-filter-bar search-placeholder="Cari nama, email, atau telepon...">
                    <select name="status" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <option value="">Semua status</option>
                        <option value="active" @selected(request('status') === 'active')>Aktif</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                    </select>
                </x-filter-bar>
            </x-slot:toolbar>

            @if ($teachers->isEmpty())
                <tr>
                    <td colspan="7">
                        <x-empty-state message="Belum ada data guru yang sesuai filter.">
                            <x-slot:action>
                                <x-button :href="route('admin.teachers.create')" variant="primary">Tambah Guru</x-button>
                            </x-slot:action>
                        </x-empty-state>
                    </td>
                </tr>
            @else
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-2.5">Nama Guru</th>
                        <th class="px-4 py-2.5">Email</th>
                        <th class="px-4 py-2.5">Telepon</th>
                        <th class="px-4 py-2.5 text-right">Jumlah Kelas</th>
                        <th class="px-4 py-2.5">Izin Input Nilai</th>
                        <th class="px-4 py-2.5">Status Akun</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($teachers as $teacher)
                    @php
                        $canGrade = (bool) ($teacher->teacherProfile?->can_input_grades ?? false);
                        $resetPayload = [
                            'id' => $teacher->id,
                            'name' => $teacher->name,
                            'reset_url' => route('admin.teachers.password', $teacher),
                        ];
                    @endphp
                    <tr class="hover:bg-[#FAFAFA]">
                        <td class="px-4 py-3">
                            <p class="font-medium text-ink">{{ $teacher->name }}</p>
                            @if ($teacher->teacherProfile?->specialization)
                                <p class="mt-0.5 text-xs text-ink-3">{{ $teacher->teacherProfile->specialization }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-ink-2">{{ $teacher->email }}</td>
                        <td class="px-4 py-3 text-ink-2 tabular-nums">{{ $teacher->phone ?: '-' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $teacher->taught_classes_count }}</td>
                        <td class="px-4 py-3">
                            <x-badge :variant="$canGrade ? 'success' : 'neutral'">
                                {{ $canGrade ? 'Diizinkan' : 'Nonaktif' }}
                            </x-badge>
                        </td>
                        <td class="px-4 py-3">
                            <x-badge :variant="$teacher->is_active ? 'success' : 'neutral'">
                                {{ $teacher->is_active ? 'Aktif' : 'Nonaktif' }}
                            </x-badge>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                            <x-button :href="route('admin.teachers.edit', $teacher)" variant="secondary" size="sm">
                                Edit
                            </x-button>
                            <x-button variant="secondary" size="sm" @click="openReset({{ Js::from($resetPayload) }})">
                                Reset Password
                            </x-button>
                            <x-button
                                :variant="$teacher->is_active ? 'danger-outline' : 'secondary'"
                                size="sm"
                                @click="$dispatch('open-modal', 'toggle-teacher-{{ $teacher->id }}')"
                            >
                                {{ $teacher->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </x-button>
                        </td>
                    </tr>
                @endforeach
            @endif

            @if ($teachers->total() > 0)
                <x-slot:footer>
                    {{ $teachers->links() }}
                </x-slot:footer>
            @endif
        </x-table>

        {{-- Modal Reset Password Guru --}}
        <x-modal
            name="reset-teacher-password"
            title="Reset Password Guru"
            max-width="md"
            :show="$hasPasswordErrors"
        >
            <form id="reset-teacher-password-form" method="POST" :action="resetAction" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="reset_user_id" :value="resetUserId ?? ''">
                <input type="hidden" name="reset_user_name" :value="resetUserName">

                <p class="text-sm text-ink-2">
                    Atur password baru untuk akun guru <span class="font-medium text-ink" x-text="resetUserName"></span>.
                </p>

                <x-form.input
                    name="password"
                    type="password"
                    label="Password baru"
                    required
                    hint="Minimal 8 karakter."
                    bag="resetPassword"
                />

                <x-form.input
                    name="password_confirmation"
                    type="password"
                    label="Konfirmasi password baru"
                    required
                    bag="resetPassword"
                />
            </form>

            <x-slot:footer>
                <x-button variant="secondary" @click="$dispatch('close-modal', 'reset-teacher-password')">Batal</x-button>
                <x-button type="submit" form="reset-teacher-password-form" variant="primary">Simpan Password</x-button>
            </x-slot:footer>
        </x-modal>

        @foreach ($teachers as $teacher)
            <x-confirm-modal
                name="toggle-teacher-{{ $teacher->id }}"
                :title="($teacher->is_active ? 'Nonaktifkan' : 'Aktifkan').' akun '.$teacher->name.'?'"
                :message="$teacher->is_active
                    ? 'Akun guru yang dinonaktifkan tidak dapat login ke sistem, namun data kelas dan riwayat penilaian tetap tersimpan.'
                    : 'Akun guru akan diaktifkan kembali sehingga dapat login ke sistem.'"
                :action="route('admin.teachers.toggle-active', $teacher)"
                method="PATCH"
                :confirm-label="$teacher->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun'"
                :confirm-variant="$teacher->is_active ? 'danger' : 'primary'"
            />
        @endforeach
    </div>
</x-layouts.app>
