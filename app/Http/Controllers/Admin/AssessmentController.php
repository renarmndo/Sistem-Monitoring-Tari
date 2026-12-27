<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssessmentRequest;
use App\Models\Assessment;
use App\Models\Category;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\GradeCalculator;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly GradeCalculator $gradeCalculator
    ) {}

    public function index(Request $request): View
    {
        $assessments = Assessment::query()
            ->with([
                'enrollment.student',
                'enrollment.danceClass.category',
                'enrollment.danceClass.teacher',
                'creator',
                'updater',
            ])
            ->when($request->filled('dance_class_id'), function ($query) use ($request): void {
                $query->whereHas('enrollment', fn ($q) => $q->where('dance_class_id', $request->query('dance_class_id')));
            })
            ->when($request->filled('category_id'), function ($query) use ($request): void {
                $query->whereHas('enrollment.danceClass', fn ($q) => $q->where('category_id', $request->query('category_id')));
            })
            ->when($request->filled('teacher_id'), function ($query) use ($request): void {
                $query->whereHas('enrollment.danceClass', fn ($q) => $q->where('teacher_id', $request->query('teacher_id')));
            })
            ->when($request->filled('period'), fn ($query) => $query->where('period', $request->query('period')))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = trim((string) $request->query('search'));
                $query->whereHas('enrollment.student', function ($studentQuery) use ($search): void {
                    $studentQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('assessment_date')
            ->orderByDesc('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        $activePeriod = (string) $this->settings->get('active_period', 'Semester Ganjil 2026/2027');

        $periods = Assessment::query()
            ->select('period')
            ->distinct()
            ->orderBy('period')
            ->pluck('period', 'period');

        return view('admin.assessments.index', [
            'assessments' => $assessments,
            'classes' => DanceClass::query()->orderBy('name')->pluck('name', 'id'),
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
            'teachers' => User::query()->role(UserRole::Teacher)->orderBy('name')->pluck('name', 'id'),
            'periods' => $periods,
            'activePeriod' => $activePeriod,
        ]);
    }

    public function students(DanceClass $class): JsonResponse
    {
        $enrollments = Enrollment::query()
            ->where('dance_class_id', $class->id)
            ->approved()
            ->with('student')
            ->get()
            ->map(fn (Enrollment $enrollment): array => [
                'enrollment_id' => $enrollment->id,
                'student_name' => $enrollment->student?->name ?? '-',
                'student_email' => $enrollment->student?->email ?? '',
            ])
            ->sortBy('student_name')
            ->values();

        return response()->json($enrollments);
    }

    public function store(AssessmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $score = isset($validated['score']) && $validated['score'] !== ''
            ? (float) $validated['score']
            : null;

        Assessment::query()->create([
            'enrollment_id' => $validated['enrollment_id'],
            'period' => trim($validated['period']),
            'assessment_date' => $validated['assessment_date'],
            'score' => $score,
            'grade' => $this->gradeCalculator->fromScore($score),
            'evaluation_notes' => filled($validated['evaluation_notes'] ?? null) ? trim((string) $validated['evaluation_notes']) : null,
            'progress_notes' => filled($validated['progress_notes'] ?? null) ? trim((string) $validated['progress_notes']) : null,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('admin.assessments.index')
            ->with('success', 'Nilai siswa berhasil ditambahkan.');
    }

    public function update(AssessmentRequest $request, Assessment $assessment): RedirectResponse
    {
        $validated = $request->validated();
        $score = isset($validated['score']) && $validated['score'] !== ''
            ? (float) $validated['score']
            : null;

        $assessment->update([
            'period' => trim($validated['period']),
            'assessment_date' => $validated['assessment_date'],
            'score' => $score,
            'grade' => $this->gradeCalculator->fromScore($score),
            'evaluation_notes' => filled($validated['evaluation_notes'] ?? null) ? trim((string) $validated['evaluation_notes']) : null,
            'progress_notes' => filled($validated['progress_notes'] ?? null) ? trim((string) $validated['progress_notes']) : null,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('admin.assessments.index')
            ->with('success', 'Nilai siswa berhasil dikoreksi.');
    }

    public function destroy(Assessment $assessment): RedirectResponse
    {
        $assessment->delete();

        return redirect()
            ->route('admin.assessments.index')
            ->with('success', 'Data nilai berhasil dihapus.');
    }
}
