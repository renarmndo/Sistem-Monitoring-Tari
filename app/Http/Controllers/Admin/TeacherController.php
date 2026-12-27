<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetUserPasswordRequest;
use App\Http\Requests\Admin\StoreTeacherRequest;
use App\Http\Requests\Admin\UpdateTeacherRequest;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function index(Request $request): View
    {
        $teachers = User::query()
            ->role(UserRole::Teacher)
            ->with('teacherProfile')
            ->withCount('taughtClasses')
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

        return view('admin.teachers.index', [
            'teachers' => $teachers,
        ]);
    }

    public function create(): View
    {
        return view('admin.teachers.create');
    }

    public function store(StoreTeacherRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'role' => UserRole::Teacher,
                'is_active' => (bool) $validated['is_active'],
                'email_verified_at' => now(),
            ]);

            TeacherProfile::query()->create([
                'user_id' => $user->id,
                'specialization' => $validated['specialization'] ?? null,
                'bio' => $validated['bio'] ?? null,
                'can_input_grades' => (bool) $validated['can_input_grades'],
            ]);
        });

        return redirect()
            ->route('admin.teachers.index')
            ->with('success', "Akun guru {$validated['name']} berhasil dibuat.");
    }

    public function edit(User $teacher): View
    {
        $this->ensureTeacher($teacher);
        $teacher->load('teacherProfile');

        return view('admin.teachers.edit', [
            'teacher' => $teacher,
        ]);
    }

    public function update(UpdateTeacherRequest $request, User $teacher): RedirectResponse
    {
        $this->ensureTeacher($teacher);
        $validated = $request->validated();

        DB::transaction(function () use ($teacher, $validated): void {
            $teacher->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'is_active' => (bool) $validated['is_active'],
            ]);

            $teacher->teacherProfile()->updateOrCreate(
                ['user_id' => $teacher->id],
                [
                    'specialization' => $validated['specialization'] ?? null,
                    'bio' => $validated['bio'] ?? null,
                    'can_input_grades' => (bool) $validated['can_input_grades'],
                ]
            );
        });

        return redirect()
            ->route('admin.teachers.index')
            ->with('success', "Data guru {$teacher->name} berhasil diperbarui.");
    }

    public function toggleActive(User $teacher): RedirectResponse
    {
        $this->ensureTeacher($teacher);

        $teacher->update([
            'is_active' => ! $teacher->is_active,
        ]);

        $statusLabel = $teacher->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.teachers.index')
            ->with('success', "Akun guru {$teacher->name} berhasil {$statusLabel}.");
    }

    public function updatePassword(ResetUserPasswordRequest $request, User $teacher): RedirectResponse
    {
        $this->ensureTeacher($teacher);

        $teacher->update([
            'password' => $request->validated()['password'],
        ]);

        return redirect()
            ->route('admin.teachers.index')
            ->with('success', "Password guru {$teacher->name} berhasil direset.");
    }

    public function destroy(User $teacher): RedirectResponse
    {
        $this->ensureTeacher($teacher);

        $classCount = $teacher->taughtClasses()->count();
        if ($classCount > 0) {
            return redirect()
                ->route('admin.teachers.index')
                ->with('error', "Guru masih mengampu {$classCount} kelas. Pindahkan kelas ke guru lain terlebih dahulu atau nonaktifkan akun.");
        }

        $name = $teacher->name;
        $teacher->delete();

        return redirect()
            ->route('admin.teachers.index')
            ->with('success', "Akun guru {$name} berhasil dihapus.");
    }

    private function ensureTeacher(User $user): void
    {
        abort_unless($user->isTeacher(), 404);
    }
}
