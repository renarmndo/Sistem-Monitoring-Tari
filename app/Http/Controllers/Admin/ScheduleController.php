<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DayOfWeek;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ScheduleRequest;
use App\Models\DanceClass;
use App\Models\Schedule;
use App\Services\ScheduleConflictService;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function __construct(
        private readonly ScheduleConflictService $conflictService,
        private readonly SettingService $settings
    ) {}

    public function index(Request $request): View
    {
        $schedules = Schedule::query()
            ->with(['danceClass.teacher', 'danceClass.category'])
            ->whereHas('danceClass')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = trim((string) $request->query('search'));
                $query->where(function ($sub) use ($search): void {
                    $sub->where('room', 'like', "%{$search}%")
                        ->orWhere('period', 'like', "%{$search}%")
                        ->orWhereHas('danceClass', fn ($classQuery) => $classQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('period'), fn ($query) => $query->where('period', $request->query('period')))
            ->when($request->filled('day_of_week'), fn ($query) => $query->where('day_of_week', (int) $request->query('day_of_week')))
            ->when($request->filled('dance_class_id'), fn ($query) => $query->where('dance_class_id', $request->query('dance_class_id')))
            ->when($request->filled('room'), fn ($query) => $query->where('room', $request->query('room')))
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->paginate($this->perPage($request))
            ->withQueryString();

        $activePeriod = (string) $this->settings->get('active_period', 'Semester Ganjil 2026/2027');

        $periods = Schedule::query()
            ->select('period')
            ->distinct()
            ->orderBy('period')
            ->pluck('period', 'period');

        $rooms = Schedule::query()
            ->select('room')
            ->distinct()
            ->orderBy('room')
            ->pluck('room', 'room');

        $classes = DanceClass::query()
            ->with('teacher')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (DanceClass $class) => [
                $class->id => $class->name.($class->teacher ? " ({$class->teacher->name})" : ''),
            ]);

        return view('admin.schedules.index', [
            'schedules' => $schedules,
            'classes' => $classes,
            'days' => DayOfWeek::cases(),
            'periods' => $periods,
            'rooms' => $rooms,
            'activePeriod' => $activePeriod,
        ]);
    }

    public function store(ScheduleRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Schedule::query()->create([
            'dance_class_id' => $validated['dance_class_id'],
            'day_of_week' => (int) $validated['day_of_week'],
            'start_time' => $this->conflictService->normalizeTime($validated['start_time']),
            'end_time' => $this->conflictService->normalizeTime($validated['end_time']),
            'period' => trim($validated['period']),
            'room' => trim($validated['room']),
        ]);

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal pembelajaran berhasil ditambahkan.');
    }

    public function update(ScheduleRequest $request, Schedule $schedule): RedirectResponse
    {
        $validated = $request->validated();

        $schedule->update([
            'dance_class_id' => $validated['dance_class_id'],
            'day_of_week' => (int) $validated['day_of_week'],
            'start_time' => $this->conflictService->normalizeTime($validated['start_time']),
            'end_time' => $this->conflictService->normalizeTime($validated['end_time']),
            'period' => trim($validated['period']),
            'room' => trim($validated['room']),
        ]);

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal pembelajaran berhasil diperbarui.');
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal pembelajaran berhasil dihapus.');
    }
}
