<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClassStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\Grade;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\Category;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(SettingService $settings): View
    {
        $totalStudents = User::query()->role(UserRole::Student)->count();
        $activeStudents = User::query()->role(UserRole::Student)->active()->count();
        $totalTeachers = User::query()->role(UserRole::Teacher)->active()->count();
        $activeClasses = DanceClass::query()->where('status', '!=', ClassStatus::Archived->value)->count();
        $pendingCount = Enrollment::query()->pending()->count();

        $kpis = [
            'total_students' => $totalStudents,
            'active_students' => $activeStudents,
            'active_students_percent' => $totalStudents > 0 ? (int) round(($activeStudents / $totalStudents) * 100) : 0,
            'total_teachers' => $totalTeachers,
            'active_classes' => $activeClasses,
            'pending_enrollments' => $pendingCount,
        ];

        $pendingEnrollments = Enrollment::query()
            ->pending()
            ->with([
                'student',
                'danceClass' => fn ($query) => $query
                    ->with('category')
                    ->withCount('approvedEnrollments'),
            ])
            ->latest()
            ->limit(5)
            ->get();

        $categoryCapacities = Category::query()
            ->active()
            ->with([
                'danceClasses' => fn ($query) => $query
                    ->where('status', '!=', ClassStatus::Archived->value)
                    ->withCount('approvedEnrollments'),
            ])
            ->orderBy('id')
            ->get()
            ->map(function (Category $category): array {
                $totalCapacity = (int) $category->danceClasses->sum('capacity');
                $totalFilled = (int) $category->danceClasses->sum('approved_enrollments_count');
                $percent = $totalCapacity > 0 ? min(100, (int) round(($totalFilled / $totalCapacity) * 100)) : 0;

                return [
                    'name' => $category->name,
                    'classes_count' => $category->danceClasses->count(),
                    'filled' => $totalFilled,
                    'capacity' => $totalCapacity,
                    'percent' => $percent,
                ];
            });

        $totalFilledSeats = (int) $categoryCapacities->sum('filled');
        $totalSeatCapacity = (int) $categoryCapacities->sum('capacity');
        $occupancyPercent = $totalSeatCapacity > 0
            ? min(100, (int) round(($totalFilledSeats / $totalSeatCapacity) * 100))
            : 0;

        // Enrollment status breakdown
        $approvedCount = Enrollment::query()->where('status', EnrollmentStatus::Approved->value)->count();
        $rejectedCount = Enrollment::query()->where('status', EnrollmentStatus::Rejected->value)->count();
        $totalEnrollments = $approvedCount + $pendingCount + $rejectedCount;

        $enrollmentBreakdown = [
            'total' => $totalEnrollments,
            'approved' => $approvedCount,
            'pending' => $pendingCount,
            'rejected' => $rejectedCount,
            'approved_pct' => $totalEnrollments > 0 ? round(($approvedCount / $totalEnrollments) * 100, 1) : 0,
            'pending_pct' => $totalEnrollments > 0 ? round(($pendingCount / $totalEnrollments) * 100, 1) : 0,
            'rejected_pct' => $totalEnrollments > 0 ? round(($rejectedCount / $totalEnrollments) * 100, 1) : 0,
        ];

        // 6-month enrollment trend (DB-agnostic for MySQL & SQLite)
        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $startMonth = now()->startOfMonth()->subMonths(5);
        $recentEnrollmentsForTrend = Enrollment::query()
            ->where('created_at', '>=', $startMonth)
            ->get(['created_at']);

        $countsByMonth = $recentEnrollmentsForTrend
            ->groupBy(fn (Enrollment $enrollment): string => $enrollment->created_at->format('Y-m'))
            ->map->count();

        $monthlyTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $cursor = now()->startOfMonth()->subMonths($i);
            $key = $cursor->format('Y-m');
            $monthlyTrend[] = [
                'label' => $monthNames[(int) $cursor->format('n')].' '.$cursor->format('y'),
                'short' => $monthNames[(int) $cursor->format('n')],
                'count' => (int) ($countsByMonth[$key] ?? 0),
            ];
        }
        $maxMonthlyCount = max(1, (int) collect($monthlyTrend)->max('count'));

        // Grade distribution & academy average score
        $scoredAssessments = Assessment::query()
            ->whereNotNull('score')
            ->get(['score', 'grade']);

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

        // Today's studio sessions
        $todayIso = now()->dayOfWeekIso;
        $todaySchedules = Schedule::query()
            ->where('day_of_week', $todayIso)
            ->whereHas('danceClass', fn ($query) => $query->where('status', '!=', ClassStatus::Archived->value))
            ->with(['danceClass.category', 'danceClass.teacher'])
            ->orderBy('start_time')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'kpis' => $kpis,
            'pendingEnrollments' => $pendingEnrollments,
            'categoryCapacities' => $categoryCapacities,
            'occupancy' => [
                'filled' => $totalFilledSeats,
                'capacity' => $totalSeatCapacity,
                'percent' => $occupancyPercent,
            ],
            'enrollmentBreakdown' => $enrollmentBreakdown,
            'monthlyTrend' => $monthlyTrend,
            'maxMonthlyCount' => $maxMonthlyCount,
            'averageScore' => $averageScore,
            'totalScored' => $totalScored,
            'gradeDistribution' => $gradeDistribution,
            'todaySchedules' => $todaySchedules,
            'activePeriod' => (string) $settings->get('active_period', '-'),
            'allowRegistration' => $settings->bool('allow_student_registration', true),
            'allowTeacherGrading' => $settings->bool('allow_teacher_grading', true),
        ]);
    }
}
