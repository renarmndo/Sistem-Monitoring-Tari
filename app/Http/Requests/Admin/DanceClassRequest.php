<?php

namespace App\Http\Requests\Admin;

use App\Enums\ClassStatus;
use App\Enums\UserRole;
use App\Models\DanceClass;
use App\Models\User;
use App\Services\ScheduleConflictService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DanceClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var DanceClass|null $danceClass */
        $danceClass = $this->route('class');

        return [
            'name' => ['required', 'string', 'max:150'],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where(function ($query) use ($danceClass): void {
                    $query->whereNull('deleted_at')
                        ->where(function ($sub) use ($danceClass): void {
                            $sub->where('is_active', true);
                            if ($danceClass) {
                                $sub->orWhere('id', $danceClass->category_id);
                            }
                        });
                }),
            ],
            'teacher_id' => [
                'required',
                Rule::exists('users', 'id')->where(function ($query) use ($danceClass): void {
                    $query->whereNull('deleted_at')
                        ->where('role', UserRole::Teacher->value)
                        ->where(function ($sub) use ($danceClass): void {
                            $sub->where('is_active', true);
                            if ($danceClass) {
                                $sub->orWhere('id', $danceClass->teacher_id);
                            }
                        });
                }),
            ],
            'description' => ['required', 'string', 'max:3000'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'status' => ['required', Rule::enum(ClassStatus::class)],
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

                /** @var DanceClass|null $danceClass */
                $danceClass = $this->route('class');
                if (! $danceClass) {
                    return;
                }

                $approvedCount = $danceClass->approvedEnrollments()->count();
                if ((int) $this->input('capacity') < $approvedCount) {
                    $validator->errors()->add(
                        'capacity',
                        "Kapasitas tidak boleh lebih kecil dari jumlah siswa aktif saat ini ({$approvedCount} siswa)."
                    );
                }

                $newTeacherId = (int) $this->input('teacher_id');
                if ($newTeacherId !== (int) $danceClass->teacher_id) {
                    $conflictService = app(ScheduleConflictService::class);
                    $result = $conflictService->checkTeacherForClass($danceClass, $newTeacherId);

                    if ($result !== null) {
                        $teacherName = User::query()->whereKey($newTeacherId)->value('name') ?? 'Guru terpilih';
                        $conflict = $result['conflict'];
                        $validator->errors()->add(
                            'teacher_id',
                            "Bentrok guru: {$teacherName} sudah mengajar kelas {$conflict->danceClass->name} pada {$conflict->day_of_week->label()} {$conflict->time_range} ({$conflict->period})."
                        );
                    }
                }
            },
        ];
    }
}
