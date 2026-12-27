<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnrollmentRequest extends FormRequest
{
    protected $errorBag = 'enrollment';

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
            'student_note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
