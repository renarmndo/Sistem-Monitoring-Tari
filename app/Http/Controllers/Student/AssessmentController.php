<?php

namespace App\Http\Controllers\Student;

use App\Enums\Grade;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\DanceClass;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    public function index(Request $request): View
    {
        $studentId = $request->user()->id;

        $approvedClassIds = Enrollment::query()
            ->where('student_id', $studentId)
            ->approved()
            ->pluck('dance_class_id');

        $myClasses = DanceClass::query()
            ->whereIn('id', $approvedClassIds)
            ->orderBy('name')
            ->pluck('name', 'id');

        $baseQuery = Assessment::query()
            ->whereHas('enrollment', fn ($query) => $query->where('student_id', $studentId)->approved());

        $periods = (clone $baseQuery)
            ->select('period')
            ->distinct()
            ->orderBy('period')
            ->pluck('period', 'period');

        $filteredQuery = (clone $baseQuery)
            ->when($request->filled('dance_class_id'), function ($query) use ($request): void {
                $query->whereHas('enrollment', fn ($q) => $q->where('dance_class_id', $request->query('dance_class_id')));
            })
            ->when($request->filled('period'), fn ($query) => $query->where('period', $request->query('period')));

        $summaryStats = (clone $filteredQuery)
            ->selectRaw('COUNT(*) as total_count, AVG(score) as avg_score')
            ->first();

        $averageScore = $summaryStats?->avg_score !== null ? round((float) $summaryStats->avg_score, 2) : null;
        $averageGrade = Grade::fromScore($averageScore);

        $assessments = (clone $filteredQuery)
            ->with([
                'enrollment.danceClass.category',
                'enrollment.danceClass.teacher',
                'creator',
                'updater',
            ])
            ->orderByDesc('assessment_date')
            ->orderByDesc('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('student.assessments.index', [
            'assessments' => $assessments,
            'myClasses' => $myClasses,
            'periods' => $periods,
            'averageScore' => $averageScore,
            'averageGrade' => $averageGrade,
            'totalEvaluations' => (int) ($summaryStats?->total_count ?? 0),
        ]);
    }
}
