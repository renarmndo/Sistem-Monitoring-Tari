<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\DanceClass;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClassController extends Controller
{
    public function index(Request $request): View
    {
        $classes = DanceClass::query()
            ->where('teacher_id', $request->user()->id)
            ->with('category')
            ->withCount(['approvedEnrollments', 'schedules'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = trim((string) $request->query('search'));
                $query->where('name', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('teacher.classes.index', [
            'classes' => $classes,
        ]);
    }

    public function show(Request $request, DanceClass $class): View
    {
        Gate::authorize('viewAsTeacher', $class);

        $class->load(['category', 'schedules'])
            ->loadCount('approvedEnrollments');

        $enrollments = Enrollment::query()
            ->where('dance_class_id', $class->id)
            ->approved()
            ->with([
                'student.studentProfile',
                'assessments' => fn ($query) => $query->orderByDesc('assessment_date')->orderByDesc('id'),
            ])
            ->latest('verified_at')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('teacher.classes.show', [
            'danceClass' => $class,
            'enrollments' => $enrollments,
        ]);
    }
}
