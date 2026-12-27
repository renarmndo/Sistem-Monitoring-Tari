<?php

namespace App\Http\Controllers\Student;

use App\Enums\DayOfWeek;
use App\Enums\Grade;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, SettingService $settings): View
    {
        $student = $request->user();
        $studentId = $student->id;
        $todayIso = now()->dayOfWeekIso;

        $approvedEnrollments = Enrollment::query()
            ->where('student_id', $studentId)
            ->approved()
            ->with(['danceClass.category', 'danceClass.teacher'])
            ->latest('verified_at')
            ->get();

        $approvedClassIds = $approvedEnrollments->pluck('dance_class_id');

        $pendingCount = Enrollment::query()
            ->where('student_id', $studentId)
            ->pending()
            ->count();

        $allAssessments = Assessment::query()
            ->whereHas('enrollment', fn ($query) => $query->where('student_id', $studentId)->approved())
            ->with(['enrollment.danceClass', 'creator', 'updater'])
            ->orderByDesc('assessment_date')
            ->orderByDesc('id')
            ->get();

        $assessmentsCount = $allAssessments->count();
        $recentAssessments = $allAssessments->take(4)->values();

        $scoredAssessments = $allAssessments->whereNotNull('score');
        $averageScore = $scoredAssessments->isNotEmpty()
            ? round((float) $scoredAssessments->avg('score'), 1)
            : null;
        $averageGrade = $averageScore !== null ? Grade::fromScore($averageScore) : null;
        $highestScore = $scoredAssessments->isNotEmpty()
            ? round((float) $scoredAssessments->max('score'), 1)
            : null;

        // Chronological trend of last 8 scored assessments for SVG sparkline chart
        $scoreTrend = $scoredAssessments
            ->take(8)
            ->reverse()
            ->values()
            ->map(fn (Assessment $assessment): array => [
                'date' => $assessment->assessment_date?->format('d/m') ?? '-',
                'full_date' => $assessment->assessment_date?->format('d/m/Y') ?? '-',
                'class_name' => $assessment->enrollment?->danceClass?->name ?? '-',
                'score' => round((float) $assessment->score, 1),
                'grade' => $assessment->grade?->value ?? '-',
            ])
            ->all();

        $allSchedules = Schedule::query()
            ->whereIn('dance_class_id', $approvedClassIds)
            ->whereHas('danceClass')
            ->with(['danceClass.category', 'danceClass.teacher'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        $upcomingSchedules = $allSchedules
            ->sortBy(function (Schedule $schedule) use ($todayIso): string {
                $offset = ($schedule->day_of_week->value - $todayIso + 7) % 7;

                return sprintf('%d-%s', $offset, $schedule->start_time);
            })
            ->take(5)
            ->values();

        $shortDays = [
            1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min',
        ];
        $weeklyMap = collect(DayOfWeek::cases())->map(function (DayOfWeek $day) use ($allSchedules, $todayIso, $shortDays): array {
            $dayCount = $allSchedules->filter(fn (Schedule $schedule): bool => $schedule->day_of_week === $day)->count();

            return [
                'short' => $shortDays[$day->value],
                'label' => $day->label(),
                'count' => $dayCount,
                'is_today' => $day->value === $todayIso,
            ];
        })->all();

        $recentEnrollments = Enrollment::query()
            ->where('student_id', $studentId)
            ->with(['danceClass.category'])
            ->latest()
            ->limit(5)
            ->get();

        return view('student.dashboard', [
            'student' => $student,
            'activePeriod' => (string) $settings->get('active_period', '-'),
            'kpis' => [
                'active_classes' => $approvedClassIds->count(),
                'pending_enrollments' => $pendingCount,
                'assessments_count' => $assessmentsCount,
                'average_score' => $averageScore,
                'average_grade' => $averageGrade,
                'highest_score' => $highestScore,
            ],
            'todayIso' => $todayIso,
            'approvedEnrollments' => $approvedEnrollments,
            'upcomingSchedules' => $upcomingSchedules,
            'nextSchedule' => $upcomingSchedules->first(),
            'weeklyMap' => $weeklyMap,
            'scoreTrend' => $scoreTrend,
            'recentEnrollments' => $recentEnrollments,
            'recentAssessments' => $recentAssessments,
        ]);
    }
}
