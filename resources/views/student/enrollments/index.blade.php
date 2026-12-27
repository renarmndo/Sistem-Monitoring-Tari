@use('App\Enums\ClassStatus')
@use('App\Enums\EnrollmentStatus')

@php
    $enrollmentErrors = $errors->getBag('enrollment');
    $hasEnrollmentErrors = $enrollmentErrors->isNotEmpty();
@endphp

<x-layouts.app
    title="Status Pendaftaran"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('student.dashboard')],
        ['label' => 'Daftar Kelas', 'url' => route('student.classes.index')],
        ['label' => 'Status Pendaftaran'],
    ]"
>
    <div
        x-data="{
            reasonModal: { className: '', reason: '', verifiedAt: '' },
            reEnroll: {
                classId: @js($hasEnrollmentErrors ? old('dance_class_id', '') : ''),
                className: @js($hasEnrollmentErrors ? old('re_enroll_class_name', '') : ''),
                category: '',
                teacher: '',
                remaining: '',
            },
            openReason(item) {
                this.reasonModal = item;
                this.$dispatch('open-modal', 'rejection-reason-modal');
            },
            openReEnroll(item) {
                this.reEnroll = item;
                this.$dispatch('open-modal', 're-enroll-modal');
            }
        }"
    >
        <x-page-header
            title="Status Pendaftaran"
            description="Pantau riwayat pengajuan pendaftaran kelas tari beserta hasil verifikasi administrator."
        >
            <x-slot:actions>
                <x-button :href="route('student.classes.index')" variant="primary">Jelajahi Kelas</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table>
            @if ($enrollments->isEmpty())
                <tr>
                    <td colspan="7">
                        <x-empty-state message="Anda belum pernah mengajukan pendaftaran kelas tari.">
                            <x-slot:action>
                                <x-button :href="route('student.classes.index')" variant="primary">Lihat Daftar Kelas</x-button>
                            </x-slot:action>
                        </x-empty-state>
                    </td>
                </tr>
            @else
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-2.5 w-12">No</th>
                        <th class="px-4 py-2.5">Kelas</th>
                        <th class="px-4 py-2.5">Kategori</th>
                        <th class="px-4 py-2.5">Tanggal Pengajuan</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5">Keterangan</th>
                        <th class="px-4 py-2.5 text-right w-16">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($enrollments as $enrollment)
                    @php
                        $class = $enrollment->danceClass;
                        $isRejected = $enrollment->status === EnrollmentStatus::Rejected;
                        $canReEnroll = $isRejected
                            && $class
                            && $class->status === ClassStatus::Open
                            && $class->remaining_capacity > 0
                            && ! in_array($class->id, $activeClassIds, true);

                        $reasonPayload = [
                            'className' => $class?->name ?? '-',
                            'reason' => $enrollment->rejection_reason ?: 'Tidak ada catatan tambahan dari administrator.',
                            'verifiedAt' => $enrollment->verified_at?->format('d/m/Y H:i') ?? '-',
                        ];

                        $reEnrollPayload = $class ? [
                            'classId' => $class->id,
                            'className' => $class->name,
                            'category' => $class->category?->name ?? '-',
                            'teacher' => $class->teacher?->name ?? '-',
                            'remaining' => $class->remaining_capacity.' dari '.$class->capacity.' kursi',
                        ] : null;
                    @endphp
                    <tr class="hover:bg-[#FAFAFA]">
                        <td class="px-4 py-3 text-ink-3 tabular-nums">{{ ($enrollments->firstItem() ?? 1) + $loop->index }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-ink">{{ $class?->name ?? '-' }}</p>
                            <p class="mt-0.5 text-xs text-ink-3">{{ $class?->teacher?->name ?? '-' }}</p>
                        </td>
                        <td class="px-4 py-3">
                            @if ($class?->category)
                                <x-badge variant="brand">{{ $class->category->name }}</x-badge>
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-4 py-3 text-ink-2 tabular-nums whitespace-nowrap">
                            {{ $enrollment->created_at?->format('d/m/Y H:i') }}
                        </td>
                        <td class="px-4 py-3">
                            <x-badge :variant="$enrollment->status->badgeVariant()">
                                {{ $enrollment->status->label() }}
                            </x-badge>
                        </td>
                        <td class="px-4 py-3 text-ink-2 max-w-xs">
                            @if ($isRejected)
                                <p class="line-clamp-1">{{ $enrollment->rejection_reason ?: 'Pengajuan ditolak.' }}</p>
                            @elseif ($enrollment->status === EnrollmentStatus::Approved)
                                <p class="text-xs text-ink-3">Disetujui {{ $enrollment->verified_at?->format('d/m/Y') }}</p>
                            @else
                                <p class="text-xs text-ink-3">Menunggu verifikasi admin</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <x-action-menu :label="'Aksi pendaftaran '.($class?->name ?? '')">
                                @if ($isRejected)
                                    <x-action-item @click="openReason({{ Js::from($reasonPayload) }})">Lihat Alasan</x-action-item>
                                    @if ($canReEnroll && $reEnrollPayload)
                                        <x-action-item variant="brand" @click="openReEnroll({{ Js::from($reEnrollPayload) }})">Daftar Ulang</x-action-item>
                                    @endif
                                @elseif ($class)
                                    <x-action-item :href="route('student.classes.show', $class)">Detail Kelas</x-action-item>
                                @endif
                            </x-action-menu>
                        </td>
                    </tr>
                @endforeach
            @endif

            @if ($enrollments->total() > 0)
                <x-slot:footer>
                    {{ $enrollments->links() }}
                </x-slot:footer>
            @endif
        </x-table>

        {{-- Detail Modal Alasan Penolakan --}}
        <x-modal name="rejection-reason-modal" title="Alasan Penolakan Pendaftaran" max-width="lg">
            <div class="space-y-3">
                <div>
                    <p class="text-xs text-ink-3">Kelas</p>
                    <p class="mt-0.5 font-medium text-ink" x-text="reasonModal.className"></p>
                </div>
                <div>
                    <p class="text-xs text-ink-3">Tanggal Verifikasi</p>
                    <p class="mt-0.5 text-sm text-ink-2 tabular-nums" x-text="reasonModal.verifiedAt"></p>
                </div>
                <div>
                    <p class="text-xs text-ink-3">Alasan Penolakan</p>
                    <div class="mt-1 rounded-md border border-danger-border bg-danger-bg px-3.5 py-3 text-sm text-danger-text leading-6" x-text="reasonModal.reason"></div>
                </div>
            </div>

            <x-slot:footer>
                <x-button variant="secondary" @click="$dispatch('close-modal', 'rejection-reason-modal')">Tutup</x-button>
            </x-slot:footer>
        </x-modal>

        {{-- Modal Daftar Ulang --}}
        <x-modal
            name="re-enroll-modal"
            title="Ajukan Pendaftaran Ulang"
            max-width="md"
            :show="$hasEnrollmentErrors"
        >
            <form id="re-enroll-form" method="POST" action="{{ route('student.enrollments.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="dance_class_id" :value="reEnroll.classId">
                <input type="hidden" name="re_enroll_class_name" :value="reEnroll.className">

                <div class="rounded-md border border-line bg-canvas p-3.5 text-sm space-y-1">
                    <p class="font-medium text-ink" x-text="reEnroll.className"></p>
                    <p class="text-xs text-ink-2">
                        <span x-text="reEnroll.category"></span> &middot; Pengajar: <span x-text="reEnroll.teacher"></span>
                    </p>
                    <p class="text-xs text-ink-3 tabular-nums">
                        Sisa kuota: <span x-text="reEnroll.remaining"></span>
                    </p>
                </div>

                <x-form.textarea
                    name="student_note"
                    label="Catatan untuk admin (opsional)"
                    rows="3"
                    maxlength="500"
                    placeholder="Tambahkan keterangan untuk pengajuan ulang..."
                    bag="enrollment"
                />
            </form>

            <x-slot:footer>
                <x-button variant="secondary" @click="$dispatch('close-modal', 're-enroll-modal')">Batal</x-button>
                <x-button type="submit" form="re-enroll-form" variant="primary">Kirim Pendaftaran</x-button>
            </x-slot:footer>
        </x-modal>
    </div>
</x-layouts.app>
