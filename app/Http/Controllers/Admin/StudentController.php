<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetUserPasswordRequest;
use App\Http\Requests\Admin\StoreStudentRequest;
use App\Http\Requests\Admin\UpdateStudentRequest;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $students = User::query()
            ->role(UserRole::Student)
            ->with('studentProfile')
            ->withCount([
                'enrollments as approved_enrollments_count' => fn ($query) => $query->where('status', EnrollmentStatus::Approved->value),
            ])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = trim((string) $request->query('search'));
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), function ($query) use ($request): void {
                $query->where('is_active', $request->query('status') === 'active');
            })
            ->orderBy('name')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('admin.students.index', [
            'students' => $students,
        ]);
    }

    public function create(): View
    {
        return view('admin.students.create');
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => $validated['password'],
                'role' => UserRole::Student,
                'is_active' => (bool) $validated['is_active'],
                'email_verified_at' => now(),
            ]);

            StudentProfile::query()->create([
                'user_id' => $user->id,
                'date_of_birth' => $validated['date_of_birth'],
                'address' => $validated['address'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.students.index')
            ->with('success', "Data siswa {$validated['name']} berhasil ditambahkan.");
    }

    public function show(User $student): View
    {
        $this->ensureStudent($student);

        $student->load([
            'studentProfile',
            'enrollments' => fn ($query) => $query
                ->with(['danceClass.category', 'danceClass.teacher', 'danceClass.schedules', 'verifier', 'assessments.creator', 'assessments.updater'])
                ->latest(),
        ]);

        $activeEnrollments = $student->enrollments
            ->where('status', EnrollmentStatus::Approved)
            ->values();

        $assessments = $student->enrollments
            ->flatMap(fn ($enrollment) => $enrollment->assessments->map(function ($assessment) use ($enrollment) {
                $assessment->setRelation('enrollment', $enrollment);

                return $assessment;
            }))
            ->sortByDesc('assessment_date')
            ->values();

        return view('admin.students.show', [
            'student' => $student,
            'activeEnrollments' => $activeEnrollments,
            'assessments' => $assessments,
        ]);
    }

    public function edit(User $student): View
    {
        $this->ensureStudent($student);
        $student->load('studentProfile');

        return view('admin.students.edit', [
            'student' => $student,
        ]);
    }

    public function update(UpdateStudentRequest $request, User $student): RedirectResponse
    {
        $this->ensureStudent($student);
        $validated = $request->validated();

        DB::transaction(function () use ($student, $validated): void {
            $student->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'is_active' => (bool) $validated['is_active'],
            ]);

            $student->studentProfile()->updateOrCreate(
                ['user_id' => $student->id],
                [
                    'date_of_birth' => $validated['date_of_birth'],
                    'address' => $validated['address'] ?? null,
                ]
            );
        });

        return redirect()
            ->route('admin.students.index')
            ->with('success', "Data siswa {$student->name} berhasil diperbarui.");
    }

    public function toggleActive(User $student): RedirectResponse
    {
        $this->ensureStudent($student);

        $student->update([
            'is_active' => ! $student->is_active,
        ]);

        $statusLabel = $student->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.students.index')
            ->with('success', "Akun siswa {$student->name} berhasil {$statusLabel}.");
    }

    public function updatePassword(ResetUserPasswordRequest $request, User $student): RedirectResponse
    {
        $this->ensureStudent($student);

        $student->update([
            'password' => $request->validated()['password'],
        ]);

        return redirect()
            ->route('admin.students.index')
            ->with('success', "Password siswa {$student->name} berhasil direset.");
    }

    private function ensureStudent(User $user): void
    {
        abort_unless($user->isStudent(), 404);
    }
}
