<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\AssessmentRequest;
use App\Models\Assessment;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Services\GradeCalculator;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly GradeCalculator $gradeCalculator
    ) {}

    public function index(Request $request): View
    {
        $teacher = $request->user();
        $teacher->loadMissing('teacherProfile');

        $classes = DanceClass::query()
            ->where('teacher_id', $teacher->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        $selectedClassId = $request->filled('dance_class_id')
            ? (int) $request->query('dance_class_id')
            : $classes->first()?->id;

        $selectedClass = $classes->firstWhere('id', $selectedClassId);

        $activePeriod = (string) $this->settings->get('active_period', 'Semester Ganjil 2026/2027');
        $selectedPeriod = trim((string) $request->query('period', $activePeriod));
        if ($selectedPeriod === '') {
            $selectedPeriod = $activePeriod;
        }

        $canGrade = Gate::forUser($teacher)->allows('canTeacherGrade', Assessment::class);

        $enrollments = $selectedClass
            ? Enrollment::query()
                ->where('dance_class_id', $selectedClass->id)
                ->approved()
                ->with([
                    'student',
                    'danceClass',
                    'assessments' => fn ($query) => $query
                        ->where('period', $selectedPeriod)
                        ->orderByDesc('assessment_date')
                        ->orderByDesc('id'),
                ])
                ->orderBy('id')
                ->paginate($this->perPage($request))
                ->withQueryString()
            : null;

        return view('teacher.assessments.index', [
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'selectedPeriod' => $selectedPeriod,
            'activePeriod' => $activePeriod,
            'canGrade' => $canGrade,
            'enrollments' => $enrollments,
        ]);
    }

    public function store(AssessmentRequest $request): RedirectResponse
    {
        $teacher = $request->user();
        $validated = $request->validated();

        $enrollment = Enrollment::query()
            ->with('danceClass')
            ->findOrFail($validated['enrollment_id']);

        Gate::authorize('createForEnrollment', [Assessment::class, $enrollment]);

        $canGrade = Gate::forUser($teacher)->allows('canTeacherGrade', Assessment::class);
        $score = $canGrade && isset($validated['score']) && $validated['score'] !== ''
            ? (float) $validated['score']
            : null;

        Assessment::query()->create([
            'enrollment_id' => $enrollment->id,
            'period' => trim($validated['period']),
            'assessment_date' => $validated['assessment_date'],
            'score' => $score,
            'grade' => $this->gradeCalculator->fromScore($score),
            'evaluation_notes' => filled($validated['evaluation_notes'] ?? null) ? trim((string) $validated['evaluation_notes']) : null,
            'progress_notes' => filled($validated['progress_notes'] ?? null) ? trim((string) $validated['progress_notes']) : null,
            'created_by' => $teacher->id,
        ]);

        return redirect()
            ->back()
            ->with('success', 'Penilaian siswa berhasil disimpan.');
    }

    public function update(AssessmentRequest $request, Assessment $assessment): RedirectResponse
    {
        $teacher = $request->user();
        $validated = $request->validated();

        Gate::authorize('update', $assessment);

        $canGrade = Gate::forUser($teacher)->allows('canTeacherGrade', Assessment::class);

        $payload = [
            'period' => trim($validated['period']),
            'assessment_date' => $validated['assessment_date'],
            'evaluation_notes' => filled($validated['evaluation_notes'] ?? null) ? trim((string) $validated['evaluation_notes']) : null,
            'progress_notes' => filled($validated['progress_notes'] ?? null) ? trim((string) $validated['progress_notes']) : null,
            'updated_by' => $teacher->id,
        ];

        if ($canGrade) {
            $score = isset($validated['score']) && $validated['score'] !== ''
                ? (float) $validated['score']
                : null;
            $payload['score'] = $score;
            $payload['grade'] = $this->gradeCalculator->fromScore($score);
        }

        $assessment->update($payload);

        return redirect()
            ->back()
            ->with('success', 'Penilaian siswa berhasil diperbarui.');
    }
}
