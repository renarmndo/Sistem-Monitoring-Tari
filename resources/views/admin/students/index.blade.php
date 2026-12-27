@php
    $passwordErrors = $errors->getBag('resetPassword');
    $hasPasswordErrors = $passwordErrors->isNotEmpty();
    $oldResetUserId = $hasPasswordErrors ? old('reset_user_id') : null;
    $oldResetUserName = $hasPasswordErrors ? old('reset_user_name', '') : '';
    $initialResetAction = $oldResetUserId ? route('admin.students.password', $oldResetUserId) : '';

    $hasStudentFormErrors = $errors->isNotEmpty() && in_array(old('modal_context'), ['student_create', 'student_edit'], true);
    $oldStudentEditId = $hasStudentFormErrors ? old('editing_id') : null;
    $initialStudentMode = $oldStudentEditId ? 'edit' : 'create';
    $initialStudentAction = $oldStudentEditId
        ? route('admin.students.update', $oldStudentEditId)
        : route('admin.students.store');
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
            mode: @js($initialStudentMode),
            editingId: @js($oldStudentEditId),
            action: @js($initialStudentAction),
            form: {
                name: @js($hasStudentFormErrors ? old('name', '') : ''),
                email: @js($hasStudentFormErrors ? old('email', '') : ''),
                phone: @js($hasStudentFormErrors ? old('phone', '') : ''),
                date_of_birth: @js($hasStudentFormErrors ? old('date_of_birth', '') : ''),
                address: @js($hasStudentFormErrors ? old('address', '') : ''),
                is_active: @js($hasStudentFormErrors ? (bool) old('is_active', true) : true),
            },
            resetUserId: @js($oldResetUserId),
            resetUserName: @js($oldResetUserName),
            resetAction: @js($initialResetAction),
            openCreate() {
                this.mode = 'create';
                this.editingId = null;
                this.action = @js(route('admin.students.store'));
                this.form = { name: '', email: '', phone: '', date_of_birth: '', address: '', is_active: true };
                this.$dispatch('open-modal', 'student-form-modal');
            },
            openEdit(student) {
                this.mode = 'edit';
                this.editingId = student.id;
                this.action = student.update_url;
                this.form = {
                    name: student.name,
                    email: student.email,
                    phone: student.phone ?? '',
                    date_of_birth: student.date_of_birth ?? '',
                    address: student.address ?? '',
                    is_active: Boolean(student.is_active),
                };
                this.$dispatch('open-modal', 'student-form-modal');
            },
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
                <x-button variant="primary" @click="openCreate()">Tambah Siswa</x-button>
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
                    <td colspan="8">
                        <x-empty-state message="Belum ada data siswa yang sesuai filter.">
                            <x-slot:action>
                                <x-button variant="primary" @click="openCreate()">Tambah Siswa</x-button>
                            </x-slot:action>
                        </x-empty-state>
                    </td>
                </tr>
            @else
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-2.5 w-12">No</th>
                        <th class="px-4 py-2.5">Nama Siswa</th>
                        <th class="px-4 py-2.5">Email</th>
                        <th class="px-4 py-2.5">Telepon</th>
                        <th class="px-4 py-2.5">Tanggal Lahir</th>
                        <th class="px-4 py-2.5 text-right">Kelas Aktif</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right w-16">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($students as $student)
                    @php
                        $editPayload = [
                            'id' => $student->id,
                            'name' => $student->name,
                            'email' => $student->email,
                            'phone' => $student->phone,
                            'date_of_birth' => $student->studentProfile?->date_of_birth?->toDateString(),
                            'address' => $student->studentProfile?->address,
                            'is_active' => $student->is_active,
                            'update_url' => route('admin.students.update', $student),
                        ];
                        $resetPayload = [
                            'id' => $student->id,
                            'name' => $student->name,
                            'reset_url' => route('admin.students.password', $student),
                        ];
                    @endphp
                    <tr class="hover:bg-[#FAFAFA]">
                        <td class="px-4 py-3 text-ink-3 tabular-nums">{{ ($students->firstItem() ?? 1) + $loop->index }}</td>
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
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <x-action-menu :label="'Aksi untuk '.$student->name">
                                <x-action-item :href="route('admin.students.show', $student)">Detail Siswa</x-action-item>
                                <x-action-item @click="openEdit({{ Js::from($editPayload) }})">Edit Siswa</x-action-item>
                                <x-action-item @click="openReset({{ Js::from($resetPayload) }})">Reset Password</x-action-item>
                                <div class="my-1 border-t border-line"></div>
                                <x-action-item
                                    :variant="$student->is_active ? 'danger' : 'success'"
                                    @click="$dispatch('open-modal', 'toggle-student-{{ $student->id }}')"
                                >
                                    {{ $student->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                                </x-action-item>
                            </x-action-menu>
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

        {{-- Form Modal Tambah / Edit Siswa --}}
        <x-modal
            name="student-form-modal"
            title="Form Data Siswa"
            max-width="lg"
            :show="$hasStudentFormErrors"
        >
            <form id="student-form" method="POST" :action="action" class="space-y-4">
                @csrf
                <template x-if="mode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <input type="hidden" name="modal_context" :value="mode === 'edit' ? 'student_edit' : 'student_create'">
                <input type="hidden" name="editing_id" :value="editingId ?? ''">

                @if ($hasStudentFormErrors)
                    <div class="rounded-md border border-danger-border bg-danger-bg px-3.5 py-2.5 text-xs text-danger-text">
                        Periksa kembali data siswa yang dimasukkan di bawah ini.
                    </div>
                @endif

                <div>
                    <x-form.label for="s_name" required>Nama lengkap</x-form.label>
                    <input id="s_name" name="name" type="text" x-model="form.name" required class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                    <x-form.error name="name" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-form.label for="s_email" required>Email</x-form.label>
                        <input id="s_email" name="email" type="email" x-model="form.email" required class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <x-form.error name="email" />
                    </div>
                    <div>
                        <x-form.label for="s_phone" required>Nomor telepon</x-form.label>
                        <input id="s_phone" name="phone" type="text" x-model="form.phone" required placeholder="081234567890" class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink tabular-nums focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <x-form.error name="phone" />
                    </div>
                </div>

                <div>
                    <x-form.label for="s_dob" required>Tanggal lahir</x-form.label>
                    <input id="s_dob" name="date_of_birth" type="date" x-model="form.date_of_birth" required class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink tabular-nums focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                    <x-form.error name="date_of_birth" />
                </div>

                <div>
                    <x-form.label for="s_address">Alamat</x-form.label>
                    <textarea id="s_address" name="address" rows="2" x-model="form.address" placeholder="Alamat domisili siswa (opsional)" class="w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"></textarea>
                    <x-form.error name="address" />
                </div>

                <template x-if="mode === 'create'">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-form.label for="s_password" required>Password awal</x-form.label>
                            <input id="s_password" name="password" type="password" required class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                            <x-form.error name="password" />
                        </div>
                        <div>
                            <x-form.label for="s_password_conf" required>Konfirmasi password</x-form.label>
                            <input id="s_password_conf" name="password_confirmation" type="password" required class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        </div>
                    </div>
                </template>

                <div class="flex items-start justify-between gap-4 border-t border-line pt-3">
                    <div>
                        <label for="s_active" class="block text-sm font-medium text-ink cursor-pointer">Status akun aktif</label>
                        <p class="mt-0.5 text-xs text-ink-3">Akun dapat digunakan untuk login ke panel siswa.</p>
                    </div>
                    <div class="shrink-0 pt-0.5">
                        <input type="hidden" name="is_active" value="0">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input id="s_active" type="checkbox" name="is_active" value="1" x-model="form.is_active" class="peer sr-only">
                            <span class="h-5 w-9 rounded-full bg-line-strong transition-colors peer-checked:bg-brand after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                        </label>
                    </div>
                </div>
            </form>

            <x-slot:footer>
                <x-button variant="secondary" @click="$dispatch('close-modal', 'student-form-modal')">Batal</x-button>
                <x-button type="submit" form="student-form" variant="primary">
                    <span x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Siswa'"></span>
                </x-button>
            </x-slot:footer>
        </x-modal>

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
