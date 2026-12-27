<?php

namespace App\Http\Requests\Admin;

use App\Enums\DayOfWeek;
use App\Models\DanceClass;
use App\Models\Schedule;
use App\Services\ScheduleConflictService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ScheduleRequest extends FormRequest
{
    protected $errorBag = 'schedule';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'dance_class_id' => [
                'required',
                Rule::exists('dance_classes', 'id')->whereNull('deleted_at'),
            ],
            'day_of_week' => ['required', 'integer', Rule::enum(DayOfWeek::class)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'period' => ['required', 'string', 'max:80'],
            'room' => ['required', 'string', 'max:80'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Schedule|null $schedule */
                $schedule = $this->route('schedule');
                $ignoreId = $schedule?->id;

                $data = [
                    'period' => trim((string) $this->input('period')),
                    'day_of_week' => (int) $this->input('day_of_week'),
                    'room' => trim((string) $this->input('room')),
                    'start_time' => (string) $this->input('start_time'),
                    'end_time' => (string) $this->input('end_time'),
                ];

                $conflictService = app(ScheduleConflictService::class);

                $roomConflict = $conflictService->findRoomConflict($data, $ignoreId);
                if ($roomConflict) {
                    $validator->errors()->add(
                        'room',
                        "Bentrok ruangan: {$roomConflict->room} sudah dipakai kelas {$roomConflict->danceClass->name} pada {$roomConflict->day_of_week->label()} {$roomConflict->time_range}."
                    );
                }

                $danceClass = DanceClass::query()
                    ->with('teacher')
                    ->find($this->input('dance_class_id'));

                if ($danceClass && $danceClass->teacher_id) {
                    $teacherConflict = $conflictService->findTeacherConflict(
                        (int) $danceClass->teacher_id,
                        $data,
                        $ignoreId
                    );

                    if ($teacherConflict) {
                        $teacherName = $danceClass->teacher?->name ?? 'Guru pengajar';
                        $validator->errors()->add(
                            'dance_class_id',
                            "Bentrok guru: {$teacherName} sudah mengajar kelas {$teacherConflict->danceClass->name} pada {$teacherConflict->day_of_week->label()} {$teacherConflict->time_range}."
                        );
                    }
                }
            },
        ];
    }
}
