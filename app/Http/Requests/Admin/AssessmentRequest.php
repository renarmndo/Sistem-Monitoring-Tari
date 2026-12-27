<?php

namespace App\Http\Requests\Admin;

use App\Enums\EnrollmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssessmentRequest extends FormRequest
{
    protected $errorBag = 'adminAssessment';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isUpdate = $this->route('assessment') !== null;

        return [
            'enrollment_id' => $isUpdate
                ? ['nullable']
                : [
                    'required',
                    'integer',
                    Rule::exists('enrollments', 'id')->where('status', EnrollmentStatus::Approved->value),
                ],
            'period' => ['required', 'string', 'max:80'],
            'assessment_date' => ['required', 'date'],
            'score' => ['nullable', 'numeric', 'between:0,100'],
            'evaluation_notes' => ['nullable', 'string', 'max:2000'],
            'progress_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
