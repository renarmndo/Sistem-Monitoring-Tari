@php
    $passwordErrors = $errors->getBag('resetPassword');
    $hasPasswordErrors = $passwordErrors->isNotEmpty();
    $oldResetUserId = $hasPasswordErrors ? old('reset_user_id') : null;
    $oldResetUserName = $hasPasswordErrors ? old('reset_user_name', '') : '';
    $initialResetAction = $oldResetUserId ? route('admin.teachers.password', $oldResetUserId) : '';

    $hasTeacherFormErrors = $errors->isNotEmpty() && in_array(old('modal_context'), ['teacher_create', 'teacher_edit'], true);
    $oldTeacherEditId = $hasTeacherFormErrors ? old('editing_id') : null;
    $initialTeacherMode = $oldTeacherEditId ? 'edit' : 'create';
    $initialTeacherAction = $oldTeacherEditId
        ? route('admin.teachers.update', $oldTeacherEditId)
        : route('admin.teachers.store');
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
            mode: @js($initialTeacherMode),
            editingId: @js($oldTeacherEditId),
            action: @js($initialTeacherAction),
            form: {
                name: @js($hasTeacherFormErrors ? old('name', '') : ''),
                email: @js($hasTeacherFormErrors ? old('email', '') : ''),
                phone: @js($hasTeacherFormErrors ? old('phone', '') : ''),
                specialization: @js($hasTeacherFormErrors ? old('specialization', '') : ''),
                bio: @js($hasTeacherFormErrors ? old('bio', '') : ''),
                can_input_grades: @js($hasTeacherFormErrors ? (bool) old('can_input_grades', true) : true),
                is_active: @js($hasTeacherFormErrors ? (bool) old('is_active', true) : true),
            },
            resetUserId: @js($oldResetUserId),
            resetUserName: @js($oldResetUserName),
            resetAction: @js($initialResetAction),
            openCreate() {
                this.mode = 'create';
                this.editingId = null;
                this.action = @js(route('admin.teachers.store'));
                this.form = { name: '', email: '', phone: '', specialization: '', bio: '', can_input_grades: true, is_active: true };
                this.$dispatch('open-modal', 'teacher-form-modal');
            },
            openEdit(teacher) {
                this.mode = 'edit';
                this.editingId = teacher.id;
                this.action = teacher.update_url;
                this.form = {
                    name: teacher.name,
                    email: teacher.email,
                    phone: teacher.phone ?? '',
                    specialization: teacher.specialization ?? '',
                    bio: teacher.bio ?? '',
                    can_input_grades: Boolean(teacher.can_input_grades),
                    is_active: Boolean(teacher.is_active),
                };
                this.$dispatch('open-modal', 'teacher-form-modal');
            },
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
                <x-button variant="primary" @click="openCreate()">Tambah Guru</x-button>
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
                    <td colspan="8">
                        <x-empty-state message="Belum ada data guru yang sesuai filter.">
                            <x-slot:action>
                                <x-button variant="primary" @click="openCreate()">Tambah Guru</x-button>
                            </x-slot:action>
                        </x-empty-state>
                    </td>
                </tr>
            @else
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-2.5 w-12">No</th>
                        <th class="px-4 py-2.5">Nama Guru</th>
                        <th class="px-4 py-2.5">Email</th>
                        <th class="px-4 py-2.5">Telepon</th>
                        <th class="px-4 py-2.5 text-right">Jumlah Kelas</th>
                        <th class="px-4 py-2.5">Izin Input Nilai</th>
                        <th class="px-4 py-2.5">Status Akun</th>
                        <th class="px-4 py-2.5 text-right w-16">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($teachers as $teacher)
                    @php
                        $canGrade = (bool) ($teacher->teacherProfile?->can_input_grades ?? false);
                        $editPayload = [
                            'id' => $teacher->id,
                            'name' => $teacher->name,
                            'email' => $teacher->email,
                            'phone' => $teacher->phone,
                            'specialization' => $teacher->teacherProfile?->specialization,
                            'bio' => $teacher->teacherProfile?->bio,
                            'can_input_grades' => $canGrade,
                            'is_active' => $teacher->is_active,
                            'update_url' => route('admin.teachers.update', $teacher),
                        ];
                        $resetPayload = [
                            'id' => $teacher->id,
                            'name' => $teacher->name,
                            'reset_url' => route('admin.teachers.password', $teacher),
                        ];
                    @endphp
                    <tr class="hover:bg-[#FAFAFA]">
                        <td class="px-4 py-3 text-ink-3 tabular-nums">{{ ($teachers->firstItem() ?? 1) + $loop->index }}</td>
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
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <x-action-menu :label="'Aksi untuk '.$teacher->name">
                                <x-action-item @click="openEdit({{ Js::from($editPayload) }})">Edit Guru</x-action-item>
                                <x-action-item @click="openReset({{ Js::from($resetPayload) }})">Reset Password</x-action-item>
                                <div class="my-1 border-t border-line"></div>
                                <x-action-item
                                    :variant="$teacher->is_active ? 'danger' : 'success'"
                                    @click="$dispatch('open-modal', 'toggle-teacher-{{ $teacher->id }}')"
                                >
                                    {{ $teacher->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                                </x-action-item>
                            </x-action-menu>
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

        {{-- Form Modal Tambah / Edit Guru --}}
        <x-modal
            name="teacher-form-modal"
            title="Form Akun Guru"
            max-width="lg"
            :show="$hasTeacherFormErrors"
        >
            <form id="teacher-form" method="POST" :action="action" class="space-y-4">
                @csrf
                <template x-if="mode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <input type="hidden" name="modal_context" :value="mode === 'edit' ? 'teacher_edit' : 'teacher_create'">
                <input type="hidden" name="editing_id" :value="editingId ?? ''">

                @if ($hasTeacherFormErrors)
                    <div class="rounded-md border border-danger-border bg-danger-bg px-3.5 py-2.5 text-xs text-danger-text">
                        Periksa kembali data guru yang dimasukkan di bawah ini.
                    </div>
                @endif

                <div>
                    <x-form.label for="t_name" required>Nama lengkap</x-form.label>
                    <input id="t_name" name="name" type="text" x-model="form.name" required class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                    <x-form.error name="name" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-form.label for="t_email" required>Email</x-form.label>
                        <input id="t_email" name="email" type="email" x-model="form.email" required class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <x-form.error name="email" />
                    </div>
                    <div>
                        <x-form.label for="t_phone">Nomor telepon</x-form.label>
                        <input id="t_phone" name="phone" type="text" x-model="form.phone" placeholder="081234567890" class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink tabular-nums focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <x-form.error name="phone" />
                    </div>
                </div>

                <div>
                    <x-form.label for="t_spec">Spesialisasi tari</x-form.label>
                    <input id="t_spec" name="specialization" type="text" x-model="form.specialization" placeholder="Contoh: Ballet Klasik, Hip-Hop" class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                    <x-form.error name="specialization" />
                </div>

                <div>
                    <x-form.label for="t_bio">Biografi singkat</x-form.label>
                    <textarea id="t_bio" name="bio" rows="2" x-model="form.bio" placeholder="Pengalaman mengajar guru..." class="w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"></textarea>
                    <x-form.error name="bio" />
                </div>

                <template x-if="mode === 'create'">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-form.label for="t_password" required>Password awal</x-form.label>
                            <input id="t_password" name="password" type="password" required class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                            <x-form.error name="password" />
                        </div>
                        <div>
                            <x-form.label for="t_password_conf" required>Konfirmasi password</x-form.label>
                            <input id="t_password_conf" name="password_confirmation" type="password" required class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        </div>
                    </div>
                </template>

                <div class="space-y-3 border-t border-line pt-3">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <label for="t_can_grade" class="block text-sm font-medium text-ink cursor-pointer">Izinkan input nilai siswa</label>
                            <p class="mt-0.5 text-xs text-ink-3">Guru dapat menginput skor nilai siswa pada kelas yang diajarnya.</p>
                        </div>
                        <div class="shrink-0 pt-0.5">
                            <input type="hidden" name="can_input_grades" value="0">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input id="t_can_grade" type="checkbox" name="can_input_grades" value="1" x-model="form.can_input_grades" class="peer sr-only">
                                <span class="h-5 w-9 rounded-full bg-line-strong transition-colors peer-checked:bg-brand after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                            </label>
                        </div>
                    </div>

                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <label for="t_active" class="block text-sm font-medium text-ink cursor-pointer">Status akun aktif</label>
                            <p class="mt-0.5 text-xs text-ink-3">Akun dapat digunakan untuk login ke panel guru.</p>
                        </div>
                        <div class="shrink-0 pt-0.5">
                            <input type="hidden" name="is_active" value="0">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input id="t_active" type="checkbox" name="is_active" value="1" x-model="form.is_active" class="peer sr-only">
                                <span class="h-5 w-9 rounded-full bg-line-strong transition-colors peer-checked:bg-brand after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                            </label>
                        </div>
                    </div>
                </div>
            </form>

            <x-slot:footer>
                <x-button variant="secondary" @click="$dispatch('close-modal', 'teacher-form-modal')">Batal</x-button>
                <x-button type="submit" form="teacher-form" variant="primary">
                    <span x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Guru'"></span>
                </x-button>
            </x-slot:footer>
        </x-modal>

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
