@php
    $passwordErrors = $errors->getBag('resetPassword');
    $hasPasswordErrors = $passwordErrors->isNotEmpty();
    $oldResetUserId = $hasPasswordErrors ? old('reset_user_id') : null;
    $oldResetUserName = $hasPasswordErrors ? old('reset_user_name', '') : '';
    $initialResetAction = $oldResetUserId ? route('admin.students.password', $oldResetUserId) : '';
@endphp

<x-layouts.app
    title="Manajemen Siswa"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Siswa'],
    ]"
>
    <div
        x-data="{
            resetUserId: @js($oldResetUserId),
            resetUserName: @js($oldResetUserName),
            resetAction: @js($initialResetAction),
            openReset(student) {
                this.resetUserId = student.id;
                this.resetUserName = student.name;
                this.resetAction = student.reset_url;
                this.$dispatch('open-modal', 'reset-student-password');
            }
        }"
    >
        <x-page-header
            title="Manajemen Siswa"
            description="Kelola data akun siswa, status aktif, dan riwayat keikutsertaan kelas."
        >
            <x-slot:actions>
                <x-button :href="route('admin.students.create')" variant="primary">Tambah Siswa</x-button>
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

            @if ($students->isEmpty())
                <tr>
                    <td colspan="7">
                        <x-empty-state message="Belum ada data siswa yang sesuai filter.">
                            <x-slot:action>
                                <x-button :href="route('admin.students.create')" variant="primary">Tambah Siswa</x-button>
                            </x-slot:action>
                        </x-empty-state>
                    </td>
                </tr>
            @else
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-2.5">Nama Siswa</th>
                        <th class="px-4 py-2.5">Email</th>
                        <th class="px-4 py-2.5">Telepon</th>
                        <th class="px-4 py-2.5">Tanggal Lahir</th>
                        <th class="px-4 py-2.5 text-right">Kelas Aktif</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($students as $student)
                    @php
                        $resetPayload = [
                            'id' => $student->id,
                            'name' => $student->name,
                            'reset_url' => route('admin.students.password', $student),
                        ];
                    @endphp
                    <tr class="hover:bg-[#FAFAFA]">
                        <td class="px-4 py-3 font-medium text-ink">{{ $student->name }}</td>
                        <td class="px-4 py-3 text-ink-2">{{ $student->email }}</td>
                        <td class="px-4 py-3 text-ink-2 tabular-nums">{{ $student->phone ?: '-' }}</td>
                        <td class="px-4 py-3 text-ink-2 tabular-nums">
                            {{ $student->studentProfile?->date_of_birth?->format('d/m/Y') ?? '-' }}
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $student->approved_enrollments_count }}</td>
                        <td class="px-4 py-3">
                            <x-badge :variant="$student->is_active ? 'success' : 'neutral'">
                                {{ $student->is_active ? 'Aktif' : 'Nonaktif' }}
                            </x-badge>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                            <x-button :href="route('admin.students.show', $student)" variant="secondary" size="sm">
                                Detail
                            </x-button>
                            <x-button :href="route('admin.students.edit', $student)" variant="secondary" size="sm">
                                Edit
                            </x-button>
                            <x-button variant="secondary" size="sm" @click="openReset({{ Js::from($resetPayload) }})">
                                Reset Password
                            </x-button>
                            <x-button
                                :variant="$student->is_active ? 'danger-outline' : 'secondary'"
                                size="sm"
                                @click="$dispatch('open-modal', 'toggle-student-{{ $student->id }}')"
                            >
                                {{ $student->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </x-button>
                        </td>
                    </tr>
                @endforeach
            @endif

            @if ($students->total() > 0)
                <x-slot:footer>
                    {{ $students->links() }}
                </x-slot:footer>
            @endif
        </x-table>

        {{-- Modal Reset Password Siswa --}}
        <x-modal
            name="reset-student-password"
            title="Reset Password Siswa"
            max-width="md"
            :show="$hasPasswordErrors"
        >
            <form id="reset-student-password-form" method="POST" :action="resetAction" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="reset_user_id" :value="resetUserId ?? ''">
                <input type="hidden" name="reset_user_name" :value="resetUserName">

                <p class="text-sm text-ink-2">
                    Atur password baru untuk akun siswa <span class="font-medium text-ink" x-text="resetUserName"></span>.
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
                <x-button variant="secondary" @click="$dispatch('close-modal', 'reset-student-password')">Batal</x-button>
                <x-button type="submit" form="reset-student-password-form" variant="primary">Simpan Password</x-button>
            </x-slot:footer>
        </x-modal>

        @foreach ($students as $student)
            <x-confirm-modal
                name="toggle-student-{{ $student->id }}"
                :title="($student->is_active ? 'Nonaktifkan' : 'Aktifkan').' akun '.$student->name.'?'"
                :message="$student->is_active
                    ? 'Akun siswa yang dinonaktifkan tidak dapat login, namun seluruh riwayat pendaftaran dan nilai tetap terjaga.'
                    : 'Akun siswa akan diaktifkan kembali sehingga dapat login ke sistem.'"
                :action="route('admin.students.toggle-active', $student)"
                method="PATCH"
                :confirm-label="$student->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun'"
                :confirm-variant="$student->is_active ? 'danger' : 'primary'"
            />
        @endforeach
    </div>
</x-layouts.app>
