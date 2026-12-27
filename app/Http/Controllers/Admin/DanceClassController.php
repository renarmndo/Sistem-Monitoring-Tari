<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClassStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DanceClassRequest;
use App\Models\Category;
use App\Models\DanceClass;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DanceClassController extends Controller
{
    public function index(Request $request): View
    {
        $classes = DanceClass::query()
            ->with(['category', 'teacher'])
            ->withCount(['approvedEnrollments', 'enrollments'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = trim((string) $request->query('search'));
                $query->where('name', 'like', "%{$search}%");
            })
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->query('category_id')))
            ->when($request->filled('teacher_id'), fn ($query) => $query->where('teacher_id', $request->query('teacher_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->orderBy('name')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('admin.classes.index', [
            'classes' => $classes,
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
            'activeCategories' => Category::query()->active()->orderBy('name')->pluck('name', 'id'),
            'teachers' => User::query()->role(UserRole::Teacher)->orderBy('name')->pluck('name', 'id'),
            'activeTeachers' => User::query()->role(UserRole::Teacher)->active()->orderBy('name')->pluck('name', 'id'),
            'statuses' => ClassStatus::cases(),
        ]);
    }

    public function create(): View
    {
        return view('admin.classes.create', [
            'categories' => Category::query()->active()->orderBy('name')->pluck('name', 'id'),
            'teachers' => User::query()->role(UserRole::Teacher)->active()->orderBy('name')->pluck('name', 'id'),
            'statuses' => ClassStatus::cases(),
        ]);
    }

    public function store(DanceClassRequest $request): RedirectResponse
    {
        $danceClass = DanceClass::query()->create($request->validated());

        return redirect()
            ->route('admin.classes.index')
            ->with('success', "Kelas {$danceClass->name} berhasil ditambahkan.");
    }

    public function edit(DanceClass $class): View
    {
        $class->loadCount('approvedEnrollments');

        $categories = Category::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $class->category_id))
            ->orderBy('name')
            ->pluck('name', 'id');

        $teachers = User::query()
            ->role(UserRole::Teacher)
            ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $class->teacher_id))
            ->orderBy('name')
            ->pluck('name', 'id');

        return view('admin.classes.edit', [
            'danceClass' => $class,
            'categories' => $categories,
            'teachers' => $teachers,
            'statuses' => ClassStatus::cases(),
        ]);
    }

    public function update(DanceClassRequest $request, DanceClass $class): RedirectResponse
    {
        $class->update($request->validated());

        return redirect()
            ->route('admin.classes.index')
            ->with('success', "Kelas {$class->name} berhasil diperbarui.");
    }

    public function archive(DanceClass $class): RedirectResponse
    {
        $class->update([
            'status' => ClassStatus::Archived,
        ]);

        return redirect()
            ->route('admin.classes.index')
            ->with('success', "Kelas {$class->name} berhasil diarsipkan.");
    }

    public function destroy(DanceClass $class): RedirectResponse
    {
        if ($class->enrollments()->exists()) {
            return redirect()
                ->route('admin.classes.index')
                ->with('error', 'Kelas memiliki riwayat pendaftaran sehingga tidak dapat dihapus permanen. Gunakan aksi Arsipkan.');
        }

        $name = $class->name;
        $class->forceDelete();

        return redirect()
            ->route('admin.classes.index')
            ->with('success', "Kelas {$name} berhasil dihapus.");
    }
}
