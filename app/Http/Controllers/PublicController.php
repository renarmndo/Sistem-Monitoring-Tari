<?php

namespace App\Http\Controllers;

use App\Enums\ClassStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\DanceClass;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function landing(Request $request): View
    {
        $activeCategorySlug = $request->query('category');

        $categories = Category::query()
            ->active()
            ->withCount([
                'danceClasses as open_classes_count' => fn ($query) => $query->where('status', ClassStatus::Open->value),
            ])
            ->orderBy('id')
            ->get();

        $classes = DanceClass::query()
            ->with(['category', 'teacher', 'schedules'])
            ->withCount('approvedEnrollments')
            ->where('status', ClassStatus::Open->value)
            ->when(filled($activeCategorySlug), function ($query) use ($activeCategorySlug): void {
                $query->whereHas('category', fn ($catQuery) => $catQuery->where('slug', $activeCategorySlug));
            })
            ->orderBy('name')
            ->limit(6)
            ->get();

        $teachers = User::query()
            ->role(UserRole::Teacher)
            ->active()
            ->with('teacherProfile')
            ->withCount('taughtClasses')
            ->orderBy('name')
            ->limit(3)
            ->get();

        $stats = [
            'open_classes' => DanceClass::query()->where('status', ClassStatus::Open->value)->count(),
            'active_teachers' => User::query()->role(UserRole::Teacher)->active()->count(),
            'active_categories' => $categories->count(),
        ];

        return view('public.landing', [
            'categories' => $categories,
            'classes' => $classes,
            'teachers' => $teachers,
            'activeCategorySlug' => $activeCategorySlug,
            'totalOpenClasses' => $stats['open_classes'],
            'stats' => $stats,
        ]);
    }
}
