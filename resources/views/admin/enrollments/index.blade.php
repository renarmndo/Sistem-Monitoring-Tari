@use('App\Enums\EnrollmentStatus')

@php
    $rejectErrors = $errors->getBag('rejectEnrollment');
    $hasRejectErrors = $rejectErrors->isNotEmpty();
    $oldRejectId = $hasRejectErrors ? old('reject_enrollment_id') : null;
    $initialRejectAction = $oldRejectId ? route('admin.enrollments.reject', $oldRejectId) : '';

    $tabs = [
        'pending' => ['label' => 'Menunggu', 'count' => $counts['pending']],
        'approved' => ['label' => 'Disetujui', 'count' => $counts['approved']],
        'rejected' => ['label' => 'Ditolak', 'count' => $counts['rejected']],
        'all' => ['label' => 'Semua', 'count' => $counts['all']],
    ];
@endphp

<x-layouts.app
    title="Manajemen Pendaftaran"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Pendaftaran'],
    ]"
>
    <div
        x-data="{
            approveItem: { action: '', studentName: '', className: '', occupancy: '', remaining: 0 },
            rejectItem: {
                id: @js($oldRejectId),
                action: @js($initialRejectAction),
                studentName: @js($hasRejectErrors ? old('reject_student_name', '') : ''),
                className: @js($hasRejectErrors ? old('reject_class_name', '') : ''),
            },
            detailItem: {
                studentName: '',
                classLabel: '',
                createdAt: '',
                statusLabel: '',
                verifierName: '',
                verifiedAt: '',
                studentNote: '',
                rejectionReason: '',
            },
            openApprove(item) {
                this.approveItem = item;
                this.$dispatch('open-modal', 'approve-enrollment-modal');
            },
            openReject(item) {
                this.rejectItem = item;
                this.$dispatch('open-modal', 'reject-enrollment-modal');
            },
            openDetail(item) {
                this.detailItem = item;
                this.$dispatch('open-modal', 'detail-enrollment-modal');
            }
        }"
    >
        <x-page-header
            title="Manajemen Pendaftaran"
            description="Verifikasi pengajuan pendaftaran kelas siswa dan pantau ketersediaan kuota."
        />

        {{-- Status Tabs --}}
        <div class="mb-4 flex flex-wrap items-center gap-1.5">
            @foreach ($tabs as $tabKey => $tab)
                @php
                    $isActiveTab = $activeStatus === $tabKey;
                    $tabUrl = route('admin.enrollments.index', array_merge(
                        request()->only(['search', 'dance_class_id', 'category_id']),
                        ['status' => $tabKey]
                    ));
                @endphp
                <a
                    href="{{ $tabUrl }}"
                    @class([
                        'inline-flex h-9 items-center gap-2 rounded-md border px-3.5 text-sm font-medium transition-colors',
                        'border-brand bg-brand-tint text-brand' => $isActiveTab,
                        'border-line bg-surface text-ink-2 hover:bg-neutral-bg hover:text-ink' => ! $isActiveTab,
                    ])
                >
                    <span>{{ $tab['label'] }}</span>
                    <span class="text-xs tabular-nums {{ $isActiveTab ? 'text-brand' : 'text-ink-3' }}">{{ $tab['count'] }}</span>
                </a>
            @endforeach
        </div>

        <x-table>
            <x-slot:toolbar>
                <x-filter-bar search-placeholder="Cari nama atau email siswa..." :preserve="['status']">
                    <select name="category_id" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $id => $name)
                            <option value="{{ $id }}" @selected((string) request('category_id') === (string) $id)>{{ $name }}</option>
                        @endforeach
                    </select>

                    <select name="dance_class_id" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <option value="">Semua kelas</option>
                        @foreach ($classes as $id => $name)
                            <option value="{{ $id }}" @selected((string) request('dance_class_id') === (string) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </x-filter-bar>
            </x-slot:toolbar>

            @if ($enrollments->isEmpty())
                <tr>
                    <td colspan="7">
                        <x-empty-state message="Tidak ada data pendaftaran untuk filter saat ini." />
                    </td>
                </tr>
            @else
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-2.5 w-12">No</th>
                        <th class="px-4 py-2.5">Tanggal</th>
                        <th class="px-4 py-2.5">Siswa</th>
                        <th class="px-4 py-2.5">Kelas &amp; Kategori</th>
                        <th class="px-4 py-2.5 text-right">Sisa Kuota</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right w-16">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($enrollments as $enrollment)
                    @php
                        $class = $enrollment->danceClass;
                        $student = $enrollment->student;
                        $remaining = $class?->remaining_capacity ?? 0;
                        $occupancy = $class ? "{$class->approved_enrollments_count} / {$class->capacity}" : '-';

                        $approvePayload = [
                            'action' => route('admin.enrollments.approve', $enrollment),
                            'studentName' => $student?->name ?? '-',
                            'className' => $class?->name ?? '-',
                            'occupancy' => $occupancy,
                            'remaining' => $remaining,
                        ];

                        $rejectPayload = [
                            'id' => $enrollment->id,
                            'action' => route('admin.enrollments.reject', $enrollment),
                            'studentName' => $student?->name ?? '-',
                            'className' => $class?->name ?? '-',
                        ];

                        $detailPayload = [
                            'studentName' => $student?->name ?? '-',
                            'classLabel' => ($class?->name ?? '-').($class?->category ? ' · '.$class->category->name : ''),
                            'createdAt' => $enrollment->created_at?->format('d/m/Y H:i') ?? '-',
                            'statusLabel' => $enrollment->status->label(),
                            'verifierName' => $enrollment->verifier?->name ?? '-',
                            'verifiedAt' => $enrollment->verified_at?->format('d/m/Y H:i') ?? '-',
                            'studentNote' => $enrollment->student_note ?? '',
                            'rejectionReason' => $enrollment->rejection_reason ?? '',
                        ];
                    @endphp
                    <tr class="hover:bg-[#FAFAFA]">
                        <td class="px-4 py-3 text-ink-3 tabular-nums">{{ ($enrollments->firstItem() ?? 1) + $loop->index }}</td>
                        <td class="px-4 py-3 text-ink-2 tabular-nums whitespace-nowrap">
                            {{ $enrollment->created_at?->format('d/m/Y H:i') }}
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-ink">{{ $student?->name ?? '-' }}</p>
                            <p class="mt-0.5 text-xs text-ink-3">{{ $student?->email ?? '-' }}</p>
                            @if ($enrollment->student_note)
                                <p class="mt-0.5 text-xs text-ink-2 line-clamp-1">Catatan: {{ $enrollment->student_note }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-ink">{{ $class?->name ?? '-' }}</p>
                            @if ($class?->category)
                                <p class="mt-0.5 text-xs text-ink-3">{{ $class->category->name }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">
                            <p class="font-medium {{ $remaining <= 0 ? 'text-danger-text' : 'text-ink' }}">
                                {{ $remaining }} kursi
                            </p>
                            <p class="text-xs text-ink-3">{{ $occupancy }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <x-badge :variant="$enrollment->status->badgeVariant()">
                                {{ $enrollment->status->label() }}
                            </x-badge>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <x-action-menu :label="'Aksi pendaftaran '.($student?->name ?? '')">
                                @if ($enrollment->status === EnrollmentStatus::Pending)
                                    <x-action-item variant="success" @click="openApprove({{ Js::from($approvePayload) }})">Setujui Pendaftaran</x-action-item>
                                    <x-action-item variant="danger" @click="openReject({{ Js::from($rejectPayload) }})">Tolak Pendaftaran</x-action-item>
                                @else
                                    <x-action-item @click="openDetail({{ Js::from($detailPayload) }})">Lihat Detail</x-action-item>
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

        @include('admin.enrollments._modals')
    </div>
</x-layouts.app>
