@php
    $adminErrors = $errors->getBag('adminAssessment');
    $hasErrors = $adminErrors->isNotEmpty();
    $oldEditingId = $hasErrors ? old('editing_assessment_id') : null;
    $initialMode = $oldEditingId ? 'edit' : 'create';
    $initialAction = $oldEditingId
        ? route('admin.assessments.update', $oldEditingId)
        : route('admin.assessments.store');
@endphp

<x-layouts.app
    title="Manajemen Nilai"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Nilai'],
    ]"
>
    <div
        x-data="{
            mode: @js($initialMode),
            editingId: @js($oldEditingId),
            action: @js($initialAction),
            selectedClassId: @js($hasErrors ? (string) old('modal_class_id', '') : ''),
            studentsList: [],
            loadingStudents: false,
            editStudentLabel: @js($hasErrors ? old('modal_student_label', '') : ''),
            editClassLabel: @js($hasErrors ? old('modal_class_label', '') : ''),
            form: {
                enrollment_id: @js($hasErrors ? (string) old('enrollment_id', '') : ''),
                period: @js($hasErrors ? old('period', $activePeriod) : $activePeriod),
                assessment_date: @js($hasErrors ? old('assessment_date', now()->toDateString()) : now()->toDateString()),
                score: @js($hasErrors ? old('score', '') : ''),
                evaluation_notes: @js($hasErrors ? old('evaluation_notes', '') : ''),
                progress_notes: @js($hasErrors ? old('progress_notes', '') : ''),
            },
            detailItem: {
                studentName: '',
                classLabel: '',
                period: '',
                date: '',
                scoreLabel: '',
                evaluationNotes: '',
                progressNotes: '',
                createdBy: '',
                updatedBy: '',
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
            async loadStudents(classId) {
                this.studentsList = [];
                this.form.enrollment_id = '';
                if (!classId) return;
                this.loadingStudents = true;
                try {
                    const url = @js(url('/admin/assessments/classes')).concat('/', classId, '/students');
                    const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (response.ok) {
                        this.studentsList = await response.json();
                    }
                } finally {
                    this.loadingStudents = false;
                }
            },
            openCreate() {
                this.mode = 'create';
                this.editingId = null;
                this.action = @js(route('admin.assessments.store'));
                this.selectedClassId = '';
                this.studentsList = [];
                this.form = {
                    enrollment_id: '',
                    period: @js($activePeriod),
                    assessment_date: @js(now()->toDateString()),
                    score: '',
                    evaluation_notes: '',
                    progress_notes: '',
                };
                this.$dispatch('open-modal', 'admin-assessment-modal');
            },
            openEdit(item) {
                this.mode = 'edit';
                this.editingId = item.id;
                this.action = item.updateUrl;
                this.editStudentLabel = item.studentName;
                this.editClassLabel = item.classLabel;
                this.form = {
                    enrollment_id: String(item.enrollmentId),
                    period: item.period,
                    assessment_date: item.assessmentDate,
                    score: item.score !== null ? String(item.score) : '',
                    evaluation_notes: item.evaluationNotes ?? '',
                    progress_notes: item.progressNotes ?? '',
                };
                this.$dispatch('open-modal', 'admin-assessment-modal');
            },
            openDetail(item) {
                this.detailItem = item;
                this.$dispatch('open-modal', 'admin-assessment-detail-modal');
            }
        }"
    >
        <x-page-header
            title="Manajemen Nilai"
            description="Lihat, tambahkan, koreksi, dan kelola seluruh nilai serta evaluasi siswa."
        >
            <x-slot:actions>
                <x-button variant="primary" @click="openCreate()">Tambah Nilai</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table>
            <x-slot:toolbar>
                <x-filter-bar search-placeholder="Cari nama atau email siswa...">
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

                    <select name="teacher_id" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <option value="">Semua guru</option>
                        @foreach ($teachers as $id => $name)
                            <option value="{{ $id }}" @selected((string) request('teacher_id') === (string) $id)>{{ $name }}</option>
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
                    <td colspan="7">
                        <x-empty-state message="Belum ada data nilai atau evaluasi yang sesuai filter.">
                            <x-slot:action>
                                <x-button variant="primary" @click="openCreate()">Tambah Nilai</x-button>
                            </x-slot:action>
                        </x-empty-state>
                    </td>
                </tr>
            @else
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-2.5 w-12">No</th>
                        <th class="px-4 py-2.5">Siswa</th>
                        <th class="px-4 py-2.5">Kelas &amp; Kategori</th>
                        <th class="px-4 py-2.5">Periode</th>
                        <th class="px-4 py-2.5 text-right">Skor &amp; Predikat</th>
                        <th class="px-4 py-2.5">Diperbarui Oleh</th>
                        <th class="px-4 py-2.5 text-right w-16">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($assessments as $assessment)
                    @php
                        $student = $assessment->enrollment?->student;
                        $class = $assessment->enrollment?->danceClass;
                        $actor = $assessment->updater ?? $assessment->creator;
                        $scoreLabel = $assessment->score !== null
                            ? number_format((float) $assessment->score, 2).($assessment->grade ? " ({$assessment->grade->value} - {$assessment->grade->label()})" : '')
                            : 'Evaluasi saja';

                        $editPayload = [
                            'id' => $assessment->id,
                            'enrollmentId' => $assessment->enrollment_id,
                            'studentName' => $student?->name ?? '-',
                            'classLabel' => ($class?->name ?? '-').($class?->category ? ' · '.$class->category->name : ''),
                            'updateUrl' => route('admin.assessments.update', $assessment),
                            'period' => $assessment->period,
                            'assessmentDate' => $assessment->assessment_date?->toDateString() ?? now()->toDateString(),
                            'score' => $assessment->score,
                            'evaluationNotes' => $assessment->evaluation_notes,
                            'progressNotes' => $assessment->progress_notes,
                        ];

                        $detailPayload = [
                            'studentName' => $student?->name ?? '-',
                            'classLabel' => ($class?->name ?? '-').($class?->category ? ' · '.$class->category->name : ''),
                            'period' => $assessment->period,
                            'date' => $assessment->assessment_date?->format('d/m/Y') ?? '-',
                            'scoreLabel' => $scoreLabel,
                            'evaluationNotes' => $assessment->evaluation_notes ?: '-',
                            'progressNotes' => $assessment->progress_notes ?: '-',
                            'createdBy' => $assessment->creator?->name ?? '-',
                            'updatedBy' => $assessment->updater ? $assessment->updater->name.' ('.$assessment->updated_at?->format('d/m/Y H:i').')' : '-',
                        ];
                    @endphp
                    <tr class="hover:bg-[#FAFAFA]">
                        <td class="px-4 py-3 text-ink-3 tabular-nums">{{ ($assessments->firstItem() ?? 1) + $loop->index }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-ink">{{ $student?->name ?? '-' }}</p>
                            <p class="mt-0.5 text-xs text-ink-3">{{ $student?->email ?? '-' }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-ink">{{ $class?->name ?? '-' }}</p>
                            @if ($class?->category)
                                <p class="mt-0.5 text-xs text-ink-3">{{ $class->category->name }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-ink">{{ $assessment->period }}</p>
                            <p class="mt-0.5 text-xs text-ink-3 tabular-nums">{{ $assessment->assessment_date?->format('d/m/Y') }}</p>
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">
                            @if ($assessment->score !== null)
                                <span class="font-medium text-ink">{{ number_format((float) $assessment->score, 2) }}</span>
                                @if ($assessment->grade)
                                    <x-badge variant="brand" class="ml-1">{{ $assessment->grade->value }}</x-badge>
                                @endif
                            @else
                                <span class="text-xs text-ink-3">Evaluasi saja</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-sm text-ink-2">{{ $actor?->name ?? '-' }}</p>
                            <p class="mt-0.5 text-xs text-ink-3 tabular-nums">{{ $assessment->updated_at?->format('d/m/Y H:i') }}</p>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <x-action-menu :label="'Aksi nilai '.($student?->name ?? '')">
                                <x-action-item @click="openDetail({{ Js::from($detailPayload) }})">Lihat Detail</x-action-item>
                                <x-action-item @click="openEdit({{ Js::from($editPayload) }})">Koreksi Nilai</x-action-item>
                                <div class="my-1 border-t border-line"></div>
                                <x-action-item variant="danger" @click="$dispatch('open-modal', 'delete-assessment-{{ $assessment->id }}')">Hapus Nilai</x-action-item>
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

        {{-- Form Modal Tambah / Koreksi Nilai --}}
        <x-modal
            name="admin-assessment-modal"
            title="Form Nilai & Evaluasi Siswa"
            max-width="lg"
            :show="$hasErrors"
        >
            <form id="admin-assessment-form" method="POST" :action="action" class="space-y-4">
                @csrf
                <template x-if="mode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <input type="hidden" name="editing_assessment_id" :value="editingId ?? ''">
                <input type="hidden" name="modal_class_id" :value="selectedClassId">
                <input type="hidden" name="modal_student_label" :value="editStudentLabel">
                <input type="hidden" name="modal_class_label" :value="editClassLabel">

                <template x-if="mode === 'create'">
                    <div class="space-y-4">
                        <div>
                            <x-form.label for="a_class" required>Pilih kelas tari</x-form.label>
                            <select
                                id="a_class"
                                x-model="selectedClassId"
                                @change="loadStudents($event.target.value)"
                                required
                                class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                            >
                                <option value="">Pilih kelas terlebih dahulu</option>
                                @foreach ($classes as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-form.label for="a_enrollment" required>Pilih siswa aktif</x-form.label>
                            <select
                                id="a_enrollment"
                                name="enrollment_id"
                                x-model="form.enrollment_id"
                                :disabled="!selectedClassId || loadingStudents"
                                required
                                class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15 disabled:bg-neutral-bg disabled:text-ink-3"
                            >
                                <option value="" x-text="loadingStudents ? 'Memuat daftar siswa...' : (selectedClassId ? (studentsList.length ? 'Pilih siswa' : 'Belum ada siswa aktif di kelas ini') : 'Pilih kelas terlebih dahulu')"></option>
                                <template x-for="student in studentsList" :key="student.enrollment_id">
                                    <option :value="student.enrollment_id" x-text="student.student_name + ' (' + student.student_email + ')'"></option>
                                </template>
                            </select>
                            <x-form.error name="enrollment_id" bag="adminAssessment" />
                        </div>
                    </div>
                </template>

                <template x-if="mode === 'edit'">
                    <div class="rounded-md border border-line bg-canvas p-3.5 text-sm">
                        <p class="font-medium text-ink" x-text="editStudentLabel"></p>
                        <p class="mt-0.5 text-xs text-ink-2" x-text="editClassLabel"></p>
                    </div>
                </template>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-form.label for="a_period" required>Periode</x-form.label>
                        <input
                            id="a_period"
                            name="period"
                            type="text"
                            x-model="form.period"
                            required
                            class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                        >
                        <x-form.error name="period" bag="adminAssessment" />
                    </div>

                    <div>
                        <x-form.label for="a_date" required>Tanggal penilaian</x-form.label>
                        <input
                            id="a_date"
                            name="assessment_date"
                            type="date"
                            x-model="form.assessment_date"
                            required
                            class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink tabular-nums focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                        >
                        <x-form.error name="assessment_date" bag="adminAssessment" />
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label for="a_score" class="block text-sm font-medium text-ink">Skor nilai (0–100)</label>
                        <span class="text-xs font-medium text-brand tabular-nums">
                            Predikat: <span x-text="previewGrade(form.score)"></span>
                        </span>
                    </div>
                    <input
                        id="a_score"
                        name="score"
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        x-model="form.score"
                        placeholder="Contoh: 88.5"
                        class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink tabular-nums focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                    >
                    <x-form.error name="score" bag="adminAssessment" />
                </div>

                <div>
                    <x-form.label for="a_eval">Catatan evaluasi</x-form.label>
                    <textarea
                        id="a_eval"
                        name="evaluation_notes"
                        rows="3"
                        x-model="form.evaluation_notes"
                        class="w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                    ></textarea>
                    <x-form.error name="evaluation_notes" bag="adminAssessment" />
                </div>

                <div>
                    <x-form.label for="a_progress">Catatan perkembangan</x-form.label>
                    <textarea
                        id="a_progress"
                        name="progress_notes"
                        rows="2"
                        x-model="form.progress_notes"
                        class="w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                    ></textarea>
                    <x-form.error name="progress_notes" bag="adminAssessment" />
                </div>
            </form>

            <x-slot:footer>
                <x-button variant="secondary" @click="$dispatch('close-modal', 'admin-assessment-modal')">Batal</x-button>
                <x-button type="submit" form="admin-assessment-form" variant="primary">
                    <span x-text="mode === 'edit' ? 'Simpan Koreksi' : 'Simpan Nilai'"></span>
                </x-button>
            </x-slot:footer>
        </x-modal>

        {{-- Detail Modal --}}
        <x-modal name="admin-assessment-detail-modal" title="Detail Nilai & Evaluasi" max-width="lg">
            <dl class="space-y-3 text-sm">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-ink-3">Nama Siswa</dt>
                        <dd class="mt-0.5 font-medium text-ink" x-text="detailItem.studentName"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-3">Kelas</dt>
                        <dd class="mt-0.5 text-ink" x-text="detailItem.classLabel"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-3">Periode &amp; Tanggal</dt>
                        <dd class="mt-0.5 text-ink-2 tabular-nums" x-text="detailItem.period + ' (' + detailItem.date + ')'"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-3">Skor &amp; Predikat</dt>
                        <dd class="mt-0.5 font-medium text-ink tabular-nums" x-text="detailItem.scoreLabel"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-3">Diinput Oleh</dt>
                        <dd class="mt-0.5 text-ink-2" x-text="detailItem.createdBy"></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-3">Koreksi Terakhir</dt>
                        <dd class="mt-0.5 text-ink-2 tabular-nums" x-text="detailItem.updatedBy"></dd>
                    </div>
                </div>

                <div class="border-t border-line pt-3">
                    <dt class="text-xs text-ink-3">Catatan Evaluasi</dt>
                    <dd class="mt-1 rounded-md border border-line bg-canvas px-3 py-2 text-ink-2 whitespace-pre-line" x-text="detailItem.evaluationNotes"></dd>
                </div>

                <div>
                    <dt class="text-xs text-ink-3">Catatan Perkembangan</dt>
                    <dd class="mt-1 rounded-md border border-line bg-canvas px-3 py-2 text-ink-2 whitespace-pre-line" x-text="detailItem.progressNotes"></dd>
                </div>
            </dl>

            <x-slot:footer>
                <x-button variant="secondary" @click="$dispatch('close-modal', 'admin-assessment-detail-modal')">Tutup</x-button>
            </x-slot:footer>
        </x-modal>

        @foreach ($assessments as $assessment)
            <x-confirm-modal
                name="delete-assessment-{{ $assessment->id }}"
                title="Hapus data nilai?"
                :message="'Data nilai siswa '.($assessment->enrollment?->student?->name ?? '').' untuk periode '.$assessment->period.' akan dihapus.'"
                :action="route('admin.assessments.destroy', $assessment)"
                method="DELETE"
                confirm-label="Hapus Nilai"
                confirm-variant="danger"
            />
        @endforeach
    </div>
</x-layouts.app>
