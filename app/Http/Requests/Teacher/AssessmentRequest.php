<?php

namespace App\Http\Requests\Teacher;

use App\Models\Assessment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AssessmentRequest extends FormRequest
{
    protected $errorBag = 'teacherAssessment';

    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || ! $user->isTeacher()) {
            return false;
        }

        // Reject score submission with 403 if teacher lacks grading permission
        if ($this->filled('score') && ! Gate::forUser($user)->allows('canTeacherGrade', Assessment::class)) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isUpdate = $this->route('assessment') !== null;

        return [
            'enrollment_id' => $isUpdate ? ['nullable'] : ['required', 'integer', 'exists:enrollments,id'],
            'period' => ['required', 'string', 'max:80'],
            'assessment_date' => ['required', 'date'],
            'score' => ['nullable', 'numeric', 'between:0,100'],
            'evaluation_notes' => ['nullable', 'string', 'max:2000'],
            'progress_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
