<?php

namespace App\Services;

use App\Models\DanceClass;
use App\Models\Schedule;
use Illuminate\Database\Eloquent\Builder;

class ScheduleConflictService
{
    public function normalizeTime(string $time): string
    {
        $trimmed = trim($time);

        return strlen($trimmed) === 5 ? "{$trimmed}:00" : $trimmed;
    }

    /**
     * @param  array{period: string, day_of_week: int, room: string, start_time: string, end_time: string}  $data
     */
    public function findRoomConflict(array $data, ?int $ignoreScheduleId = null): ?Schedule
    {
        $startTime = $this->normalizeTime($data['start_time']);
        $endTime = $this->normalizeTime($data['end_time']);
        $normalizedRoom = mb_strtolower(trim($data['room']));

        return Schedule::query()
            ->with(['danceClass.teacher'])
            ->whereHas('danceClass')
            ->where('period', $data['period'])
            ->where('day_of_week', (int) $data['day_of_week'])
            ->whereRaw('LOWER(TRIM(room)) = ?', [$normalizedRoom])
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->when($ignoreScheduleId, fn (Builder $query) => $query->whereKeyNot($ignoreScheduleId))
            ->first();
    }

    /**
     * @param  array{period: string, day_of_week: int, start_time: string, end_time: string}  $data
     */
    public function findTeacherConflict(int $teacherId, array $data, ?int $ignoreScheduleId = null): ?Schedule
    {
        $startTime = $this->normalizeTime($data['start_time']);
        $endTime = $this->normalizeTime($data['end_time']);

        return Schedule::query()
            ->with(['danceClass.teacher'])
            ->whereHas('danceClass', fn (Builder $query) => $query->where('teacher_id', $teacherId))
            ->where('period', $data['period'])
            ->where('day_of_week', (int) $data['day_of_week'])
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->when($ignoreScheduleId, fn (Builder $query) => $query->whereKeyNot($ignoreScheduleId))
            ->first();
    }

    /**
     * @return array{schedule: Schedule, conflict: Schedule}|null
     */
    public function checkTeacherForClass(DanceClass $danceClass, int $newTeacherId): ?array
    {
        $schedules = $danceClass->schedules()->get();

        foreach ($schedules as $schedule) {
            $conflict = $this->findTeacherConflict(
                $newTeacherId,
                [
                    'period' => $schedule->period,
                    'day_of_week' => $schedule->day_of_week->value,
                    'start_time' => (string) $schedule->start_time,
                    'end_time' => (string) $schedule->end_time,
                ],
                $schedule->id
            );

            if ($conflict) {
                return [
                    'schedule' => $schedule,
                    'conflict' => $conflict,
                ];
            }
        }

        return null;
    }
}
