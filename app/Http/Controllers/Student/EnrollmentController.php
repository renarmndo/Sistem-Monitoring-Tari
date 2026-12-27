<?php

namespace App\Http\Controllers\Student;

use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreEnrollmentRequest;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Services\EnrollmentService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnrollmentController extends Controller
{
    public function __construct(
        private readonly EnrollmentService $enrollmentService
    ) {}

    public function index(Request $request): View
    {
        $student = $request->user();

        $enrollments = Enrollment::query()
            ->where('student_id', $student->id)
            ->with([
                'danceClass' => fn ($query) => $query
                    ->with(['category', 'teacher'])
                    ->withCount('approvedEnrollments'),
                'verifier',
            ])
            ->latest()
            ->paginate($this->perPage($request))
            ->withQueryString();

        $activeClassIds = Enrollment::query()
            ->where('student_id', $student->id)
            ->whereIn('status', [EnrollmentStatus::Pending->value, EnrollmentStatus::Approved->value])
            ->pluck('dance_class_id')
            ->all();

        return view('student.enrollments.index', [
            'enrollments' => $enrollments,
            'activeClassIds' => $activeClassIds,
        ]);
    }

    public function store(StoreEnrollmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $danceClass = DanceClass::query()->findOrFail($validated['dance_class_id']);

        try {
            $this->enrollmentService->submit(
                $request->user(),
                $danceClass,
                $validated['student_note'] ?? null
            );
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('student.enrollments.index')
            ->with('success', "Pendaftaran untuk kelas {$danceClass->name} berhasil dikirim dan menunggu verifikasi.");
    }
}
