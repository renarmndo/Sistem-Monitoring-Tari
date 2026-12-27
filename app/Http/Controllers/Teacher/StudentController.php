<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\DanceClass;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $teacherId = $request->user()->id;

        $classes = DanceClass::query()
            ->where('teacher_id', $teacherId)
            ->orderBy('name')
            ->pluck('name', 'id');

        $enrollments = Enrollment::query()
            ->approved()
            ->whereHas('danceClass', fn ($query) => $query->where('teacher_id', $teacherId))
            ->with([
                'student.studentProfile',
                'danceClass.category',
                'assessments' => fn ($query) => $query->orderByDesc('assessment_date')->orderByDesc('id'),
            ])
            ->when($request->filled('dance_class_id'), fn ($query) => $query->where('dance_class_id', $request->query('dance_class_id')))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = trim((string) $request->query('search'));
                $query->whereHas('student', function ($studentQuery) use ($search): void {
                    $studentQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->latest('verified_at')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('teacher.students.index', [
            'enrollments' => $enrollments,
            'classes' => $classes,
        ]);
    }
}
