<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingRequest extends FormRequest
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
        return [
            'academy_name' => ['required', 'string', 'max:120'],
            'academy_tagline' => ['required', 'string', 'max:200'],
            'academy_description' => ['nullable', 'string', 'max:1000'],
            'academy_address' => ['nullable', 'string', 'max:500'],
            'academy_email' => ['nullable', 'email', 'max:150'],
            'academy_phone' => ['nullable', 'string', 'max:50'],
            'academy_hours' => ['nullable', 'string', 'max:120'],
            'academy_logo' => ['nullable', 'image', 'max:2048'],
            'active_period' => ['required', 'string', 'max:80'],
            'allow_teacher_grading' => ['required', 'boolean'],
            'allow_student_registration' => ['required', 'boolean'],
        ];
    }
}
