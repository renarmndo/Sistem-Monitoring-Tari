@php
    $rejectErrors = $errors->getBag('rejectEnrollment');
    $hasRejectErrors = $rejectErrors->isNotEmpty();
    $oldRejectId = $hasRejectErrors ? old('reject_enrollment_id') : null;
    $initialRejectAction = $oldRejectId ? route('admin.enrollments.reject', $oldRejectId) : '';
@endphp

<x-layouts.app
    title="Dashboard Superadmin"
    :breadcrumbs="[['label' => 'Home']]"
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
            hoveredMonth: null,
            openApprove(item) {
                this.approveItem = item;
                this.$dispatch('open-modal', 'approve-enrollment-modal');
            },
            openReject(item) {
                this.rejectItem = item;
                this.$dispatch('open-modal', 'reject-enrollment-modal');
            }
        }"
    >
        <x-page-header
            title="Dashboard"
            :description="'Periode aktif: '.$activePeriod"
        >
            <x-slot:actions>
                <x-button :href="route('admin.classes.index', ['create' => 1])" variant="primary">Tambah Kelas</x-button>
            </x-slot:actions>
        </x-page-header>

        <div class="space-y-5">
        {{-- Tier 1: Unified Metric Strip --}}
        <div class="grid grid-cols-2 divide-y divide-line overflow-hidden rounded-lg border border-line bg-surface sm:divide-y-0 sm:divide-x lg:grid-cols-4">
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-ink-3">Total Siswa</p>
                <p class="mt-1.5 text-2xl font-semibold tracking-tight text-ink tabular-nums">{{ $kpis['total_students'] }}</p>
                <p class="mt-1 text-xs text-ink-2 tabular-nums">{{ $kpis['active_students'] }} akun aktif</p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-ink-3">Total Guru</p>
                <p class="mt-1.5 text-2xl font-semibold tracking-tight text-ink tabular-nums">{{ $kpis['total_teachers'] }}</p>
                <p class="mt-1 text-xs text-ink-2">Pengajar aktif</p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-ink-3">Kelas Aktif</p>
                <p class="mt-1.5 text-2xl font-semibold tracking-tight text-ink tabular-nums">{{ $kpis['active_classes'] }}</p>
                <p class="mt-1 text-xs text-ink-2 tabular-nums">Okupansi {{ $occupancy['percent'] }}% ({{ $occupancy['filled'] }}/{{ $occupancy['capacity'] }})</p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-ink-3">Menunggu Verifikasi</p>
                <p class="mt-1.5 text-2xl font-semibold tracking-tight tabular-nums {{ $kpis['pending_enrollments'] > 0 ? 'text-brand' : 'text-ink' }}">
                    {{ $kpis['pending_enrollments'] }}
                </p>
                <p class="mt-1 text-xs text-ink-2">
                    {{ $kpis['pending_enrollments'] > 0 ? 'Perlu ditinjau' : 'Semua terverifikasi' }}
                </p>
            </div>
        </div>

        {{-- Tier 2: Single Visual Insight Row (Trend + Capacity) --}}
        <div class="grid gap-5 lg:grid-cols-12 items-stretch">
            <div class="lg:col-span-7">
                <x-card title="Pendaftaran 6 Bulan Terakhir" class="h-full">
                    <x-slot:actions>
                        <span class="text-xs text-ink-2 tabular-nums" x-show="hoveredMonth" x-cloak>
                            <span x-text="hoveredMonth?.label"></span>:
                            <span class="font-semibold text-ink" x-text="(hoveredMonth?.count ?? 0) + ' pengajuan'"></span>
                        </span>
                        <span class="text-xs text-ink-3 tabular-nums" x-show="!hoveredMonth">
                            {{ $enrollmentBreakdown['approved'] }} disetujui &middot; {{ $enrollmentBreakdown['pending'] }} menunggu &middot; {{ $enrollmentBreakdown['rejected'] }} ditolak
                        </span>
                    </x-slot:actions>

                    <div class="relative pt-4 pb-1">
                        <div class="pointer-events-none absolute inset-x-0 top-4 bottom-7 flex flex-col justify-between">
                            <div class="border-t border-dashed border-line"></div>
                            <div class="border-t border-dashed border-line"></div>
                            <div class="border-t border-line"></div>
                        </div>

                        <div class="relative grid h-44 grid-cols-6 items-end gap-4">
                            @foreach ($monthlyTrend as $month)
                                @php
                                    $barPct = $month['count'] > 0
                                        ? max(10, (int) round(($month['count'] / $maxMonthlyCount) * 100))
                                        : 3;
                                    $isCurrentMonth = $loop->last;
                                @endphp
                                <div
                                    class="group flex h-full flex-col items-center justify-end"
                                    @mouseenter="hoveredMonth = {{ Js::from($month) }}"
                                    @mouseleave="hoveredMonth = null"
                                >
                                    <span class="mb-1.5 text-xs tabular-nums {{ $month['count'] > 0 ? 'font-medium text-ink' : 'text-ink-3' }}">
                                        {{ $month['count'] }}
                                    </span>
                                    <div class="flex h-32 w-full max-w-[38px] items-end justify-center">
                                        <div
                                            class="w-full rounded-t transition-colors duration-150 {{ $month['count'] === 0 ? 'bg-line' : ($isCurrentMonth ? 'bg-brand' : 'bg-zinc-300 group-hover:bg-brand/80') }}"
                                            style="height: {{ $barPct }}%"
                                        ></div>
                                    </div>
                                    <span class="mt-2 text-xs {{ $isCurrentMonth ? 'font-medium text-ink' : 'text-ink-3' }}">
                                        {{ $month['short'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </x-card>
            </div>

            <div class="lg:col-span-5">
                <x-card title="Kapasitas per Kategori" class="h-full">
                    <x-slot:actions>
                        <span class="text-xs text-ink-3 tabular-nums">
                            Rata-rata nilai: {{ $averageScore !== null ? number_format($averageScore, 1) : '-' }}
                        </span>
                    </x-slot:actions>

                    @if ($categoryCapacities->isEmpty())
                        <p class="text-sm text-ink-2">Belum ada kategori aktif.</p>
                    @else
                        <div class="space-y-4 pt-1">
                            @foreach ($categoryCapacities as $cat)
                                <div>
                                    <div class="flex items-baseline justify-between gap-2 text-sm">
                                        <span class="font-medium text-ink">{{ $cat['name'] }}</span>
                                        <span class="text-xs text-ink-2 tabular-nums">
                                            {{ $cat['filled'] }} / {{ $cat['capacity'] }} kursi ({{ $cat['percent'] }}%)
                                        </span>
                                    </div>
                                    <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-neutral-bg">
                                        <div class="h-full rounded-full bg-brand" style="width: {{ $cat['percent'] }}%"></div>
                                    </div>
                                    <p class="mt-1 text-xs text-ink-3 tabular-nums">{{ $cat['classes_count'] }} kelas</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            </div>
        </div>

        {{-- Tier 3: Actionable Operational Table --}}
        <x-card title="Antrean Verifikasi Terbaru" :padded="false">
            <x-slot:actions>
                <x-button :href="route('admin.enrollments.index')" variant="secondary" size="sm">
                    Lihat Semua
                </x-button>
            </x-slot:actions>

            @if ($pendingEnrollments->isEmpty())
                <x-empty-state message="Tidak ada pengajuan pendaftaran yang menunggu verifikasi saat ini." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-left">
                        <thead class="bg-[#FAFAFA] text-xs font-medium text-ink-2">
                            <tr>
                                <th class="px-4 py-2.5 w-12">No</th>
                                <th class="px-4 py-2.5">Siswa</th>
                                <th class="px-4 py-2.5">Kelas</th>
                                <th class="px-4 py-2.5 text-right">Sisa Kuota</th>
                                <th class="px-4 py-2.5 text-right w-16">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line text-sm">
                            @foreach ($pendingEnrollments as $enrollment)
                                @php
                                    $class = $enrollment->danceClass;
                                    $student = $enrollment->student;
                                    $remaining = $class?->remaining_capacity ?? 0;
                                    $occupancyText = $class ? "{$class->approved_enrollments_count} / {$class->capacity}" : '-';

                                    $approvePayload = [
                                        'action' => route('admin.enrollments.approve', $enrollment),
                                        'studentName' => $student?->name ?? '-',
                                        'className' => $class?->name ?? '-',
                                        'occupancy' => $occupancyText,
                                        'remaining' => $remaining,
                                    ];

                                    $rejectPayload = [
                                        'id' => $enrollment->id,
                                        'action' => route('admin.enrollments.reject', $enrollment),
                                        'studentName' => $student?->name ?? '-',
                                        'className' => $class?->name ?? '-',
                                    ];
                                @endphp
                                <tr class="hover:bg-[#FAFAFA]">
                                    <td class="px-4 py-3 text-ink-3 tabular-nums">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-ink">{{ $student?->name ?? '-' }}</p>
                                        <p class="mt-0.5 text-xs text-ink-3 tabular-nums">{{ $enrollment->created_at?->format('d/m/Y H:i') }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-ink">{{ $class?->name ?? '-' }}</p>
                                        @if ($class?->category)
                                            <p class="mt-0.5 text-xs text-ink-3">{{ $class->category->name }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">
                                        <span class="font-medium {{ $remaining <= 0 ? 'text-danger-text' : 'text-ink' }}">
                                            {{ $remaining }} kursi
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <x-action-menu :label="'Aksi pendaftaran '.($student?->name ?? '')">
                                            <x-action-item variant="success" @click="openApprove({{ Js::from($approvePayload) }})">Setujui Pendaftaran</x-action-item>
                                            <x-action-item variant="danger" @click="openReject({{ Js::from($rejectPayload) }})">Tolak Pendaftaran</x-action-item>
                                        </x-action-menu>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
        </div>

        @include('admin.enrollments._modals')
    </div>
</x-layouts.app>
