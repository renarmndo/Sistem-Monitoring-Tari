<?php

namespace App\Http\Controllers\Student;

use App\Enums\ClassStatus;
use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\DanceClass;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClassCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $student = $request->user();
        $activeCategorySlug = $request->query('category');

        $categories = Category::query()
            ->active()
            ->orderBy('id')
            ->get();

        $classes = DanceClass::query()
            ->with(['category', 'teacher', 'schedules'])
            ->withCount('approvedEnrollments')
            ->whereIn('status', [ClassStatus::Open->value, ClassStatus::Closed->value])
            ->when(filled($activeCategorySlug), function ($query) use ($activeCategorySlug): void {
                $query->whereHas('category', fn ($catQuery) => $catQuery->where('slug', $activeCategorySlug));
            })
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = trim((string) $request->query('search'));
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhereHas('teacher', fn ($teacherQuery) => $teacherQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name')
            ->paginate(9)
            ->withQueryString();

        $activeEnrollments = Enrollment::query()
            ->where('student_id', $student->id)
            ->whereIn('status', [EnrollmentStatus::Pending->value, EnrollmentStatus::Approved->value])
            ->get()
            ->keyBy('dance_class_id');

        $pendingCount = $activeEnrollments
            ->where('status', EnrollmentStatus::Pending)
            ->count();

        return view('student.classes.index', [
            'categories' => $categories,
            'classes' => $classes,
            'activeCategorySlug' => $activeCategorySlug,
            'activeEnrollments' => $activeEnrollments,
            'pendingCount' => $pendingCount,
        ]);
    }

    public function show(Request $request, DanceClass $class): View
    {
        abort_if($class->status === ClassStatus::Archived, 404);

        $class->load(['category', 'teacher.teacherProfile', 'schedules'])
            ->loadCount('approvedEnrollments');

        $student = $request->user();

        $activeEnrollment = Enrollment::query()
            ->where('student_id', $student->id)
            ->where('dance_class_id', $class->id)
            ->whereIn('status', [EnrollmentStatus::Pending->value, EnrollmentStatus::Approved->value])
            ->first();

        $latestRejected = Enrollment::query()
            ->where('student_id', $student->id)
            ->where('dance_class_id', $class->id)
            ->where('status', EnrollmentStatus::Rejected->value)
            ->latest()
            ->first();

        return view('student.classes.show', [
            'danceClass' => $class,
            'activeEnrollment' => $activeEnrollment,
            'latestRejected' => $latestRejected,
        ]);
    }
}
