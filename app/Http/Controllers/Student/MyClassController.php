<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyClassController extends Controller
{
    public function index(Request $request): View
    {
        $enrollments = Enrollment::query()
            ->where('student_id', $request->user()->id)
            ->approved()
            ->whereHas('danceClass')
            ->with([
                'danceClass.category',
                'danceClass.teacher',
                'danceClass.schedules',
            ])
            ->latest('verified_at')
            ->paginate(9)
            ->withQueryString();

        return view('student.my-classes.index', [
            'enrollments' => $enrollments,
        ]);
    }
}
