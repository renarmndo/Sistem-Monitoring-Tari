<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\DayOfWeek;
use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $teacherId = $request->user()->id;

        $baseQuery = Schedule::query()
            ->whereHas('danceClass', fn ($query) => $query->where('teacher_id', $teacherId));

        $periods = (clone $baseQuery)
            ->select('period')
            ->distinct()
            ->orderBy('period')
            ->pluck('period', 'period');

        $schedules = (clone $baseQuery)
            ->with([
                'danceClass' => fn ($query) => $query
                    ->with('category')
                    ->withCount('approvedEnrollments'),
            ])
            ->when($request->filled('day_of_week'), fn ($query) => $query->where('day_of_week', (int) $request->query('day_of_week')))
            ->when($request->filled('period'), fn ($query) => $query->where('period', $request->query('period')))
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('teacher.schedules.index', [
            'schedules' => $schedules,
            'days' => DayOfWeek::cases(),
            'periods' => $periods,
        ]);
    }
}
