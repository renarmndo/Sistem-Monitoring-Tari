<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\DayOfWeek;
use App\Enums\Grade;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, SettingService $settings): View
    {
        $teacher = $request->user();
        $teacher->loadMissing('teacherProfile');
        $teacherId = $teacher->id;
        $todayIso = now()->dayOfWeekIso;
        $activePeriod = (string) $settings->get('active_period', '');

        $classes = DanceClass::query()
            ->where('teacher_id', $teacherId)
            ->with('category')
            ->withCount(['approvedEnrollments', 'schedules'])
            ->orderBy('name')
            ->get();

        $classIds = $classes->pluck('id');

        $approvedEnrollments = Enrollment::query()
            ->whereIn('dance_class_id', $classIds)
            ->approved()
            ->get(['id', 'dance_class_id']);

        $totalStudents = $approvedEnrollments->count();
        $enrollmentIds = $approvedEnrollments->pluck('id');

        $totalCapacity = (int) $classes->sum('capacity');
        $occupancyPercent = $totalCapacity > 0
            ? min(100, (int) round(($totalStudents / $totalCapacity) * 100))
            : 0;

        $allSchedules = Schedule::query()
            ->whereIn('dance_class_id', $classIds)
            ->with(['danceClass.category'])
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

        // Weekly workload by day (Mon..Sun)
        $shortDays = [
            1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min',
        ];
        $weeklyWorkload = collect(DayOfWeek::cases())->map(function (DayOfWeek $day) use ($allSchedules, $todayIso, $shortDays): array {
            $dayItems = $allSchedules->filter(fn (Schedule $schedule): bool => $schedule->day_of_week === $day);

            return [
                'day' => $day,
                'short' => $shortDays[$day->value],
                'label' => $day->label(),
                'count' => $dayItems->count(),
                'is_today' => $day->value === $todayIso,
            ];
        })->all();
        $maxDailySessions = max(1, (int) collect($weeklyWorkload)->max('count'));
        $todaySessionsCount = $allSchedules->filter(fn (Schedule $s): bool => $s->day_of_week->value === $todayIso)->count();

        // Grading progress & grade distribution
        $assessments = Assessment::query()
            ->whereIn('enrollment_id', $enrollmentIds)
            ->get(['enrollment_id', 'period', 'score', 'grade']);

        $gradedInActivePeriodCount = $assessments
            ->when($activePeriod !== '', fn ($col) => $col->where('period', $activePeriod))
            ->pluck('enrollment_id')
            ->unique()
            ->count();

        $gradingCoveragePercent = $totalStudents > 0
            ? min(100, (int) round(($gradedInActivePeriodCount / $totalStudents) * 100))
            : 0;

        $scoredAssessments = $assessments->whereNotNull('score');
        $averageScore = $scoredAssessments->isNotEmpty()
            ? round((float) $scoredAssessments->avg('score'), 1)
            : null;
        $totalScored = $scoredAssessments->count();

        $gradeDistribution = collect(Grade::cases())->map(function (Grade $grade) use ($scoredAssessments, $totalScored): array {
            $count = $scoredAssessments->where('grade', $grade)->count();

            return [
                'code' => $grade->value,
                'label' => $grade->label(),
                'count' => $count,
                'percent' => $totalScored > 0 ? (int) round(($count / $totalScored) * 100) : 0,
            ];
        })->all();

        $canGrade = $settings->bool('allow_teacher_grading', true)
            && (bool) ($teacher->teacherProfile?->can_input_grades ?? false);

        return view('teacher.dashboard', [
            'teacher' => $teacher,
            'kpis' => [
                'classes_count' => $classes->count(),
                'students_count' => $totalStudents,
                'weekly_sessions' => $allSchedules->count(),
                'today_sessions' => $todaySessionsCount,
                'occupancy_percent' => $occupancyPercent,
                'average_score' => $averageScore,
            ],
            'todayIso' => $todayIso,
            'activePeriod' => $activePeriod,
            'canGrade' => $canGrade,
            'upcomingSchedules' => $upcomingSchedules,
            'classes' => $classes,
            'weeklyWorkload' => $weeklyWorkload,
            'maxDailySessions' => $maxDailySessions,
            'gradingProgress' => [
                'graded' => $gradedInActivePeriodCount,
                'total' => $totalStudents,
                'percent' => $gradingCoveragePercent,
            ],
            'gradeDistribution' => $gradeDistribution,
            'totalScored' => $totalScored,
        ]);
    }
}
