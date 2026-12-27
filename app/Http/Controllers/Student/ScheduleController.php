<?php

namespace App\Http\Controllers\Student;

use App\Enums\DayOfWeek;
use App\Http\Controllers\Controller;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $approvedClassIds = Enrollment::query()
            ->where('student_id', $request->user()->id)
            ->approved()
            ->pluck('dance_class_id');

        $myClasses = DanceClass::query()
            ->whereIn('id', $approvedClassIds)
            ->orderBy('name')
            ->pluck('name', 'id');

        $periods = Schedule::query()
            ->whereIn('dance_class_id', $approvedClassIds)
            ->select('period')
            ->distinct()
            ->orderBy('period')
            ->pluck('period', 'period');

        $schedules = Schedule::query()
            ->whereIn('dance_class_id', $approvedClassIds)
            ->whereHas('danceClass')
            ->with(['danceClass.category', 'danceClass.teacher'])
            ->when($request->filled('dance_class_id'), fn ($query) => $query->where('dance_class_id', $request->query('dance_class_id')))
            ->when($request->filled('period'), fn ($query) => $query->where('period', $request->query('period')))
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        $groupedSchedules = collect(DayOfWeek::cases())
            ->map(function (DayOfWeek $day) use ($schedules): array {
                return [
                    'day' => $day,
                    'items' => $schedules->filter(fn (Schedule $schedule) => $schedule->day_of_week === $day)->values(),
                ];
            })
            ->filter(fn (array $group) => $group['items']->isNotEmpty())
            ->values();

        return view('student.schedules.index', [
            'groupedSchedules' => $groupedSchedules,
            'myClasses' => $myClasses,
            'periods' => $periods,
            'hasApprovedClasses' => $approvedClassIds->isNotEmpty(),
        ]);
    }
}
