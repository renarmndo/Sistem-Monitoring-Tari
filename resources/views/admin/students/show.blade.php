@php
    $hasEditErrors = $errors->isNotEmpty() && old('modal_context') === 'student_show_edit';
@endphp

<x-layouts.app
    :title="$student->name"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Siswa', 'url' => route('admin.students.index')],
        ['label' => $student->name],
    ]"
>
    <div x-data>
        <x-page-header
            :title="$student->name"
            description="Detail biodata, kelas aktif, riwayat pendaftaran, dan hasil penilaian siswa."
        >
            <x-slot:actions>
                <x-button variant="secondary" @click="$dispatch('open-modal', 'edit-student-detail-modal')">Edit Siswa</x-button>
            </x-slot:actions>
        </x-page-header>

    <div class="space-y-5">
        {{-- Biodata --}}
        <x-card title="Biodata Siswa">
            <dl class="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <dt class="text-xs text-ink-3">Nama Lengkap</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $student->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-3">Email</dt>
                    <dd class="mt-0.5 text-ink">{{ $student->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-3">Nomor Telepon</dt>
                    <dd class="mt-0.5 text-ink tabular-nums">{{ $student->phone ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-3">Tanggal Lahir</dt>
                    <dd class="mt-0.5 text-ink tabular-nums">
                        {{ $student->studentProfile?->date_of_birth?->format('d/m/Y') ?? '-' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-3">Status Akun</dt>
                    <dd class="mt-1">
                        <x-badge :variant="$student->is_active ? 'success' : 'neutral'">
                            {{ $student->is_active ? 'Aktif' : 'Nonaktif' }}
                        </x-badge>
                    </dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <dt class="text-xs text-ink-3">Alamat</dt>
                    <dd class="mt-0.5 text-ink">{{ $student->studentProfile?->address ?: '-' }}</dd>
                </div>
            </dl>
        </x-card>

        {{-- Section 1: Kelas Diikuti --}}
        <x-card title="Kelas Diikuti" :padded="false">
            @if ($activeEnrollments->isEmpty())
                <x-empty-state message="Siswa ini belum mengikuti kelas aktif." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-left">
                        <thead class="bg-[#FAFAFA] text-xs font-medium text-ink-2">
                            <tr>
                                <th class="px-4 py-2.5 w-12">No</th>
                                <th class="px-4 py-2.5">Nama Kelas</th>
                                <th class="px-4 py-2.5">Kategori</th>
                                <th class="px-4 py-2.5">Guru Pengajar</th>
                                <th class="px-4 py-2.5">Disetujui Pada</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line text-sm">
                            @foreach ($activeEnrollments as $enrollment)
                                <tr>
                                    <td class="px-4 py-3 text-ink-3 tabular-nums">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-3 font-medium text-ink">{{ $enrollment->danceClass?->name ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        @if ($enrollment->danceClass?->category)
                                            <x-badge variant="brand">{{ $enrollment->danceClass->category->name }}</x-badge>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-ink-2">{{ $enrollment->danceClass?->teacher?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-ink-2 tabular-nums">
                                        {{ $enrollment->verified_at?->format('d/m/Y H:i') ?? '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        {{-- Section 2: Riwayat Pendaftaran --}}
        <x-card title="Riwayat Pendaftaran" :padded="false">
            @if ($student->enrollments->isEmpty())
                <x-empty-state message="Belum ada riwayat pengajuan pendaftaran kelas." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-left">
                        <thead class="bg-[#FAFAFA] text-xs font-medium text-ink-2">
                            <tr>
                                <th class="px-4 py-2.5 w-12">No</th>
                                <th class="px-4 py-2.5">Tanggal Pengajuan</th>
                                <th class="px-4 py-2.5">Kelas</th>
                                <th class="px-4 py-2.5">Status</th>
                                <th class="px-4 py-2.5">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line text-sm">
                            @foreach ($student->enrollments as $enrollment)
                                <tr>
                                    <td class="px-4 py-3 text-ink-3 tabular-nums">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-3 text-ink-2 tabular-nums">{{ $enrollment->created_at?->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-3 font-medium text-ink">{{ $enrollment->danceClass?->name ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        <x-badge :variant="$enrollment->status->badgeVariant()">
                                            {{ $enrollment->status->label() }}
                                        </x-badge>
                                    </td>
                                    <td class="px-4 py-3 text-ink-2">
                                        {{ $enrollment->rejection_reason ?: ($enrollment->student_note ?: '-') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        {{-- Section 3: Riwayat Nilai --}}
        <x-card title="Riwayat Nilai dan Evaluasi" :padded="false">
            @if ($assessments->isEmpty())
                <x-empty-state message="Belum ada nilai atau catatan evaluasi untuk siswa ini." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-left">
                        <thead class="bg-[#FAFAFA] text-xs font-medium text-ink-2">
                            <tr>
                                <th class="px-4 py-2.5 w-12">No</th>
                                <th class="px-4 py-2.5">Tanggal</th>
                                <th class="px-4 py-2.5">Kelas</th>
                                <th class="px-4 py-2.5">Periode</th>
                                <th class="px-4 py-2.5 text-right">Nilai</th>
                                <th class="px-4 py-2.5">Catatan Evaluasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line text-sm">
                            @foreach ($assessments as $assessment)
                                <tr>
                                    <td class="px-4 py-3 text-ink-3 tabular-nums">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-3 text-ink-2 tabular-nums">{{ $assessment->assessment_date?->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3 font-medium text-ink">{{ $assessment->enrollment?->danceClass?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-ink-2">{{ $assessment->period }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums font-medium">
                                        @if ($assessment->score !== null)
                                            {{ number_format((float) $assessment->score, 2) }}
                                            @if ($assessment->grade)
                                                ({{ $assessment->grade->value }})
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-ink-2">{{ $assessment->evaluation_notes ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>

        {{-- Modal Edit Siswa dari Halaman Detail --}}
        <x-modal
            name="edit-student-detail-modal"
            title="Edit Siswa"
            max-width="lg"
            :show="$hasEditErrors"
        >
            <form id="edit-student-detail-form" method="POST" action="{{ route('admin.students.update', $student) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="modal_context" value="student_show_edit">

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
            </form>

            <x-slot:footer>
                <x-button variant="secondary" @click="$dispatch('close-modal', 'edit-student-detail-modal')">Batal</x-button>
                <x-button type="submit" form="edit-student-detail-form" variant="primary">Simpan Perubahan</x-button>
            </x-slot:footer>
        </x-modal>
    </div>
</x-layouts.app>
