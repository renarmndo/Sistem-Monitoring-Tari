<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'phone' => $user->isStudent()
                ? ['required', 'string', 'regex:/^[0-9]{10,15}$/']
                : ['nullable', 'string', 'max:25'],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ];

        if ($user->isStudent()) {
            $rules['date_of_birth'] = ['required', 'date', 'before:today'];
            $rules['address'] = ['nullable', 'string', 'max:1000'];
        }

        if ($user->isTeacher()) {
            $rules['specialization'] = ['nullable', 'string', 'max:120'];
            $rules['bio'] = ['nullable', 'string', 'max:2000'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Nomor telepon harus terdiri dari 10 hingga 15 digit angka.',
        ];
    }
}
