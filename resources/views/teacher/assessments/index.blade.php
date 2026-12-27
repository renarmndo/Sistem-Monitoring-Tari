@php
    $assessmentErrors = $errors->getBag('teacherAssessment');
    $hasErrors = $assessmentErrors->isNotEmpty();
    $oldAssessmentId = $hasErrors ? old('editing_assessment_id') : null;
    $initialMode = $oldAssessmentId ? 'edit' : 'create';
    $initialAction = $oldAssessmentId
        ? route('teacher.assessments.update', $oldAssessmentId)
        : route('teacher.assessments.store');
@endphp

<x-layouts.app
    title="Penilaian Siswa"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('teacher.dashboard')],
        ['label' => 'Penilaian Siswa'],
    ]"
>
    <div
        x-data="{
            mode: @js($initialMode),
            editingId: @js($oldAssessmentId),
            action: @js($initialAction),
            canGrade: @js($canGrade),
            studentName: @js($hasErrors ? old('modal_student_name', '') : ''),
            className: @js($selectedClass?->name ?? ''),
            form: {
                enrollment_id: @js($hasErrors ? (string) old('enrollment_id', '') : ''),
                period: @js($hasErrors ? old('period', $selectedPeriod) : $selectedPeriod),
                assessment_date: @js($hasErrors ? old('assessment_date', now()->toDateString()) : now()->toDateString()),
                score: @js($hasErrors ? old('score', '') : ''),
                evaluation_notes: @js($hasErrors ? old('evaluation_notes', '') : ''),
                progress_notes: @js($hasErrors ? old('progress_notes', '') : ''),
            },
            previewGrade(val) {
                if (val === '' || val === null || isNaN(Number(val))) return '-';
                const n = Number(val);
                if (n < 0 || n > 100) return 'Di luar rentang 0-100';
                if (n >= 85) return 'A (Sangat Baik)';
                if (n >= 75) return 'B (Baik)';
                if (n >= 60) return 'C (Cukup)';
                return 'D (Perlu Bimbingan)';
            },
            openCreate(item) {
                this.mode = 'create';
                this.editingId = null;
                this.action = @js(route('teacher.assessments.store'));
                this.studentName = item.studentName;
                this.form = {
                    enrollment_id: String(item.enrollmentId),
                    period: @js($selectedPeriod),
                    assessment_date: @js(now()->toDateString()),
                    score: '',
                    evaluation_notes: '',
                    progress_notes: '',
                };
                this.$dispatch('open-modal', 'teacher-assessment-modal');
            },
            openEdit(item) {
                this.mode = 'edit';
                this.editingId = item.assessmentId;
                this.action = item.updateUrl;
                this.studentName = item.studentName;
                this.form = {
                    enrollment_id: String(item.enrollmentId),
                    period: item.period,
                    assessment_date: item.assessmentDate,
                    score: item.score !== null ? String(item.score) : '',
                    evaluation_notes: item.evaluationNotes ?? '',
                    progress_notes: item.progressNotes ?? '',
                };
                this.$dispatch('open-modal', 'teacher-assessment-modal');
            }
        }"
    >
        <x-page-header
            title="Penilaian Siswa"
            description="Pantau perkembangan, berikan catatan evaluasi, dan input nilai siswa per kelas."
        />

        @if (! $canGrade)
            <div class="mb-5 rounded-lg border border-neutral-border bg-neutral-bg px-4 py-3 text-sm text-neutral-text">
                Akses input nilai saat ini dinonaktifkan oleh Administrator. Anda tetap dapat menambahkan catatan evaluasi.
            </div>
        @endif

        @if ($classes->isEmpty())
            <x-card :padded="false">
                <x-empty-state message="Anda belum memiliki kelas yang ditugaskan sehingga belum dapat melakukan penilaian." />
            </x-card>
        @else
            <x-table>
                <x-slot:toolbar>
                    <x-filter-bar :action="route('teacher.assessments.index')" :hide-search="true">
                        <select name="dance_class_id" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}" @selected($selectedClass && $selectedClass->id === $class->id)>
                                    {{ $class->name }}
                                </option>
                            @endforeach
                        </select>

                        <input
                            type="text"
                            name="period"
                            value="{{ $selectedPeriod }}"
                            placeholder="Periode penilaian"
                            class="h-9 w-full sm:w-56 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink placeholder:text-ink-3 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                        >
                    </x-filter-bar>
                </x-slot:toolbar>

                @if (! $enrollments || $enrollments->isEmpty())
                    <tr>
                        <td colspan="5">
                            <x-empty-state message="Belum ada siswa aktif (disetujui) pada kelas ini." />
                        </td>
                    </tr>
                @else
                    <x-slot:head>
                        <tr>
                            <th class="px-4 py-2.5 w-12">No</th>
                            <th class="px-4 py-2.5">Nama Siswa</th>
                            <th class="px-4 py-2.5 text-right">Nilai &amp; Predikat</th>
                            <th class="px-4 py-2.5">Ringkasan Evaluasi</th>
                            <th class="px-4 py-2.5 text-right w-16">Aksi</th>
                        </tr>
                    </x-slot:head>

                    @foreach ($enrollments as $enrollment)
                        @php
                            $latest = $enrollment->assessments->first();
                            $createPayload = [
                                'enrollmentId' => $enrollment->id,
                                'studentName' => $enrollment->student?->name ?? '-',
                            ];
                            $editPayload = $latest ? [
                                'assessmentId' => $latest->id,
                                'enrollmentId' => $enrollment->id,
                                'studentName' => $enrollment->student?->name ?? '-',
                                'updateUrl' => route('teacher.assessments.update', $latest),
                                'period' => $latest->period,
                                'assessmentDate' => $latest->assessment_date?->toDateString() ?? now()->toDateString(),
                                'score' => $latest->score,
                                'evaluationNotes' => $latest->evaluation_notes,
                                'progressNotes' => $latest->progress_notes,
                            ] : null;
                        @endphp
                        <tr class="hover:bg-[#FAFAFA]">
                            <td class="px-4 py-3 text-ink-3 tabular-nums">{{ ($enrollments->firstItem() ?? 1) + $loop->index }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-ink">{{ $enrollment->student?->name ?? '-' }}</p>
                                <p class="mt-0.5 text-xs text-ink-3">{{ $enrollment->student?->email ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">
                                @if ($latest && $latest->score !== null)
                                    <span class="font-medium text-ink">{{ number_format((float) $latest->score, 2) }}</span>
                                    @if ($latest->grade)
                                        <x-badge variant="brand" class="ml-1">{{ $latest->grade->value }}</x-badge>
                                    @endif
                                @elseif ($latest)
                                    <span class="text-xs text-ink-3">Evaluasi saja</span>
                                @else
                                    <span class="text-ink-3">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-ink-2 max-w-md">
                                @if ($latest)
                                    <p class="line-clamp-1">{{ $latest->evaluation_notes ?: ($latest->progress_notes ?: '-') }}</p>
                                    <p class="mt-0.5 text-xs text-ink-3 tabular-nums">{{ $latest->assessment_date?->format('d/m/Y') }}</p>
                                @else
                                    <span class="text-xs text-ink-3">Belum dinilai pada periode ini</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <x-action-menu :label="'Aksi penilaian '.($enrollment->student?->name ?? '')">
                                    <x-action-item variant="brand" @click="openCreate({{ Js::from($createPayload) }})">
                                        {{ $canGrade ? 'Beri Nilai Baru' : 'Beri Evaluasi Baru' }}
                                    </x-action-item>
                                    @if ($latest && $editPayload)
                                        <x-action-item @click="openEdit({{ Js::from($editPayload) }})">
                                            {{ $canGrade ? 'Edit Nilai Terakhir' : 'Edit Evaluasi Terakhir' }}
                                        </x-action-item>
                                    @endif
                                </x-action-menu>
                            </td>
                        </tr>
                    @endforeach
                @endif

                @if ($enrollments && $enrollments->total() > 0)
                    <x-slot:footer>
                        {{ $enrollments->links() }}
                    </x-slot:footer>
                @endif
            </x-table>

            {{-- Form Modal Penilaian Guru --}}
            <x-modal
                name="teacher-assessment-modal"
                title="Form Penilaian & Evaluasi Siswa"
                max-width="lg"
                :show="$hasErrors"
            >
                <form id="teacher-assessment-form" method="POST" :action="action" class="space-y-4">
                    @csrf
                    <template x-if="mode === 'edit'">
                        <input type="hidden" name="_method" value="PUT">
                    </template>
                    <input type="hidden" name="editing_assessment_id" :value="editingId ?? ''">
                    <input type="hidden" name="enrollment_id" :value="form.enrollment_id">
                    <input type="hidden" name="modal_student_name" :value="studentName">

                    <div class="rounded-md border border-line bg-canvas p-3.5 text-sm">
                        <p class="font-medium text-ink" x-text="studentName"></p>
                        <p class="mt-0.5 text-xs text-ink-2" x-text="className"></p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-form.label for="t_period" required>Periode</x-form.label>
                            <input
                                id="t_period"
                                name="period"
                                type="text"
                                x-model="form.period"
                                required
                                class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                            >
                            <x-form.error name="period" bag="teacherAssessment" />
                        </div>

                        <div>
                            <x-form.label for="t_date" required>Tanggal penilaian</x-form.label>
                            <input
                                id="t_date"
                                name="assessment_date"
                                type="date"
                                x-model="form.assessment_date"
                                required
                                class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink tabular-nums focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                            >
                            <x-form.error name="assessment_date" bag="teacherAssessment" />
                        </div>
                    </div>

                    @if ($canGrade)
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <label for="t_score" class="block text-sm font-medium text-ink">Skor nilai (0–100)</label>
                                <span class="text-xs font-medium text-brand tabular-nums">
                                    Predikat: <span x-text="previewGrade(form.score)"></span>
                                </span>
                            </div>
                            <input
                                id="t_score"
                                name="score"
                                type="number"
                                step="0.01"
                                min="0"
                                max="100"
                                x-model="form.score"
                                placeholder="Contoh: 87.5"
                                class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink tabular-nums focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                            >
                            <x-form.error name="score" bag="teacherAssessment" />
                        </div>
                    @endif

                    <div>
                        <x-form.label for="t_eval">Catatan evaluasi</x-form.label>
                        <textarea
                            id="t_eval"
                            name="evaluation_notes"
                            rows="3"
                            x-model="form.evaluation_notes"
                            placeholder="Penilaian teknik, ritme, postur, atau ekspresi..."
                            class="w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-3 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                        ></textarea>
                        <x-form.error name="evaluation_notes" bag="teacherAssessment" />
                    </div>

                    <div>
                        <x-form.label for="t_progress">Catatan perkembangan</x-form.label>
                        <textarea
                            id="t_progress"
                            name="progress_notes"
                            rows="2"
                            x-model="form.progress_notes"
                            placeholder="Saran latihan lanjutan untuk pertemuan berikutnya..."
                            class="w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-3 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                        ></textarea>
                        <x-form.error name="progress_notes" bag="teacherAssessment" />
                    </div>
                </form>

                <x-slot:footer>
                    <x-button variant="secondary" @click="$dispatch('close-modal', 'teacher-assessment-modal')">Batal</x-button>
                    <x-button type="submit" form="teacher-assessment-form" variant="primary">Simpan Penilaian</x-button>
                </x-slot:footer>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
