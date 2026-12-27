<x-layouts.app
    title="Nilai dan Evaluasi"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('student.dashboard')],
        ['label' => 'Nilai dan Evaluasi'],
    ]"
>
    <div
        x-data="{
            detailItem: {
                className: '',
                period: '',
                date: '',
                scoreLabel: '',
                assessor: '',
                evaluationNotes: '',
                progressNotes: '',
            },
            openDetail(item) {
                this.detailItem = item;
                this.$dispatch('open-modal', 'student-assessment-detail');
            }
        }"
    >
        <x-page-header
            title="Nilai dan Evaluasi"
            description="Pantau hasil penilaian, predikat, serta catatan perkembangan kemampuan tari Anda."
        />

        {{-- Ringkasan Perkembangan --}}
        <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-kpi-card
                label="Rata-rata Nilai"
                :value="$averageScore !== null ? number_format($averageScore, 2) : '-'"
                hint="Dari seluruh penilaian berskor"
            />
            <x-kpi-card
                label="Predikat Rata-rata"
                :value="$averageGrade ? $averageGrade->value.' · '.$averageGrade->label() : '-'"
                hint="Skala penilaian akademi"
            />
            <x-kpi-card
                label="Total Evaluasi Diterima"
                :value="$totalEvaluations"
                hint="Riwayat penilaian & catatan"
            />
        </div>

        <x-table>
            <x-slot:toolbar>
                <x-filter-bar :action="route('student.assessments.index')" :hide-search="true">
                    <select name="dance_class_id" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <option value="">Semua kelas saya</option>
                        @foreach ($myClasses as $id => $name)
                            <option value="{{ $id }}" @selected((string) request('dance_class_id') === (string) $id)>{{ $name }}</option>
                        @endforeach
                    </select>

                    <select name="period" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <option value="">Semua periode</option>
                        @foreach ($periods as $periodOption)
                            <option value="{{ $periodOption }}" @selected(request('period') === $periodOption)>{{ $periodOption }}</option>
                        @endforeach
                    </select>
                </x-filter-bar>
            </x-slot:toolbar>

            @if ($assessments->isEmpty())
                <tr>
                    <td colspan="8">
                        <x-empty-state message="Belum ada nilai atau catatan evaluasi yang tersedia." />
                    </td>
                </tr>
            @else
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-2.5 w-12">No</th>
                        <th class="px-4 py-2.5">Tanggal</th>
                        <th class="px-4 py-2.5">Kelas</th>
                        <th class="px-4 py-2.5">Periode</th>
                        <th class="px-4 py-2.5 text-right">Skor</th>
                        <th class="px-4 py-2.5">Predikat</th>
                        <th class="px-4 py-2.5">Penilai &amp; Catatan</th>
                        <th class="px-4 py-2.5 text-right w-16">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($assessments as $assessment)
                    @php
                        $class = $assessment->enrollment?->danceClass;
                        $assessor = $assessment->updater ?? $assessment->creator;
                        $scoreLabel = $assessment->score !== null
                            ? number_format((float) $assessment->score, 2).($assessment->grade ? " ({$assessment->grade->value} - {$assessment->grade->label()})" : '')
                            : 'Evaluasi tanpa skor';

                        $detailPayload = [
                            'className' => $class?->name ?? '-',
                            'period' => $assessment->period,
                            'date' => $assessment->assessment_date?->format('d/m/Y') ?? '-',
                            'scoreLabel' => $scoreLabel,
                            'assessor' => $assessor?->name ?? '-',
                            'evaluationNotes' => $assessment->evaluation_notes ?: 'Tidak ada catatan evaluasi.',
                            'progressNotes' => $assessment->progress_notes ?: 'Tidak ada catatan perkembangan tambahan.',
                        ];
                    @endphp
                    <tr class="hover:bg-[#FAFAFA]">
                        <td class="px-4 py-3 text-ink-3 tabular-nums">{{ ($assessments->firstItem() ?? 1) + $loop->index }}</td>
                        <td class="px-4 py-3 text-ink-2 tabular-nums whitespace-nowrap">
                            {{ $assessment->assessment_date?->format('d/m/Y') }}
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-ink">{{ $class?->name ?? '-' }}</p>
                            @if ($class?->category)
                                <p class="mt-0.5 text-xs text-ink-3">{{ $class->category->name }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-ink-2">{{ $assessment->period }}</td>
                        <td class="px-4 py-3 text-right font-medium text-ink tabular-nums">
                            {{ $assessment->score !== null ? number_format((float) $assessment->score, 2) : '-' }}
                        </td>
                        <td class="px-4 py-3">
                            @if ($assessment->grade)
                                <x-badge variant="brand">{{ $assessment->grade->value }} · {{ $assessment->grade->label() }}</x-badge>
                            @else
                                <x-badge variant="neutral">Evaluasi</x-badge>
                            @endif
                        </td>
                        <td class="px-4 py-3 max-w-xs">
                            <p class="text-xs font-medium text-ink-2">{{ $assessor?->name ?? '-' }}</p>
                            <p class="mt-0.5 text-xs text-ink-3 line-clamp-1">
                                {{ $assessment->evaluation_notes ?: ($assessment->progress_notes ?: '-') }}
                            </p>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <x-action-menu :label="'Aksi nilai '.($class?->name ?? '')">
                                <x-action-item @click="openDetail({{ Js::from($detailPayload) }})">Lihat Detail Evaluasi</x-action-item>
                            </x-action-menu>
                        </td>
                    </tr>
                @endforeach
            @endif

            @if ($assessments->total() > 0)
                <x-slot:footer>
                    {{ $assessments->links() }}
                </x-slot:footer>
            @endif
        </x-table>

        {{-- Detail Modal Catatan Evaluasi & Perkembangan --}}
        <x-modal name="student-assessment-detail" title="Detail Nilai & Evaluasi" max-width="lg">
            <dl class="space-y-3 text-sm">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-ink-3">Kelas</dt>
                        <dd class="mt-0.5 font-medium text-ink" x-text="detailItem.className"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-3">Periode &amp; Tanggal</dt>
                        <dd class="mt-0.5 text-ink-2 tabular-nums" x-text="detailItem.period + ' (' + detailItem.date + ')'"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-3">Nilai &amp; Predikat</dt>
                        <dd class="mt-0.5 font-medium text-ink tabular-nums" x-text="detailItem.scoreLabel"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-3">Penilai</dt>
                        <dd class="mt-0.5 text-ink-2" x-text="detailItem.assessor"></dd>
                    </div>
                </div>

                <div class="border-t border-line pt-3">
                    <dt class="text-xs text-ink-3">Catatan Evaluasi</dt>
                    <dd class="mt-1 rounded-md border border-line bg-canvas px-3 py-2 text-ink-2 leading-6 whitespace-pre-line" x-text="detailItem.evaluationNotes"></dd>
                </div>

                <div>
                    <dt class="text-xs text-ink-3">Catatan Perkembangan</dt>
                    <dd class="mt-1 rounded-md border border-line bg-canvas px-3 py-2 text-ink-2 leading-6 whitespace-pre-line" x-text="detailItem.progressNotes"></dd>
                </div>
            </dl>

            <x-slot:footer>
                <x-button variant="secondary" @click="$dispatch('close-modal', 'student-assessment-detail')">Tutup</x-button>
            </x-slot:footer>
        </x-modal>
    </div>
</x-layouts.app>
