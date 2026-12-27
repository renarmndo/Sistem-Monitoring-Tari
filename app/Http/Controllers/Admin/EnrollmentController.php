<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectEnrollmentRequest;
use App\Models\Category;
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
        $activeStatus = $request->has('status')
            ? (string) $request->query('status')
            : EnrollmentStatus::Pending->value;

        $validTabs = ['all', EnrollmentStatus::Pending->value, EnrollmentStatus::Approved->value, EnrollmentStatus::Rejected->value];
        if (! in_array($activeStatus, $validTabs, true)) {
            $activeStatus = EnrollmentStatus::Pending->value;
        }

        $enrollments = Enrollment::query()
            ->with([
                'student.studentProfile',
                'danceClass' => fn ($query) => $query
                    ->with(['category', 'teacher'])
                    ->withCount('approvedEnrollments'),
                'verifier',
            ])
            ->when($activeStatus !== 'all', fn ($query) => $query->where('status', $activeStatus))
            ->when($request->filled('dance_class_id'), fn ($query) => $query->where('dance_class_id', $request->query('dance_class_id')))
            ->when($request->filled('category_id'), function ($query) use ($request): void {
                $query->whereHas('danceClass', fn ($classQuery) => $classQuery->where('category_id', $request->query('category_id')));
            })
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = trim((string) $request->query('search'));
                $query->whereHas('student', function ($studentQuery) use ($search): void {
                    $studentQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($this->perPage($request))
            ->withQueryString();

        $rawCounts = Enrollment::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $counts = [
            'all' => array_sum($rawCounts),
            'pending' => (int) ($rawCounts[EnrollmentStatus::Pending->value] ?? 0),
            'approved' => (int) ($rawCounts[EnrollmentStatus::Approved->value] ?? 0),
            'rejected' => (int) ($rawCounts[EnrollmentStatus::Rejected->value] ?? 0),
        ];

        return view('admin.enrollments.index', [
            'enrollments' => $enrollments,
            'activeStatus' => $activeStatus,
            'counts' => $counts,
            'classes' => DanceClass::query()->orderBy('name')->pluck('name', 'id'),
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function approve(Request $request, Enrollment $enrollment): RedirectResponse
    {
        $enrollment->load(['student', 'danceClass']);

        try {
            $this->enrollmentService->approve($enrollment, $request->user());
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->back()
            ->with('success', "Pendaftaran atas nama {$enrollment->student->name} untuk kelas {$enrollment->danceClass->name} disetujui.");
    }

    public function reject(RejectEnrollmentRequest $request, Enrollment $enrollment): RedirectResponse
    {
        $enrollment->load(['student', 'danceClass']);

        try {
            $this->enrollmentService->reject(
                $enrollment,
                $request->user(),
                $request->validated()['rejection_reason']
            );
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->back()
            ->with('success', "Pendaftaran atas nama {$enrollment->student->name} ditolak.");
    }
}
