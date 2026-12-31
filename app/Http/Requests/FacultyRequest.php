<?php

namespace App\Http\Requests;

use App\Models\Faculty;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FacultyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $faculty = $this->route('faculty');

        return $faculty
            ? $this->user()->can('update', $faculty)
            : $this->user()->can('create', Faculty::class);
    }

    public function rules(): array
    {
        $faculty = $this->route('faculty');

        return [
            'employee_code' => [
                'required', 'alpha_dash', 'max:20',
                Rule::unique('faculties', 'employee_code')->ignore($faculty),
            ],
            'name' => ['required', 'string', 'max:100', "regex:/^[\pL\s.'-]+$/u"],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('faculties', 'email')->ignore($faculty),
            ],
            'department' => ['required', Rule::in(Faculty::DEPARTMENTS)],
            'designation' => ['required', Rule::in(Faculty::DESIGNATIONS)],
            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_code.unique' => 'This employee code is already registered.',
            'name.regex' => 'The name may contain only letters, spaces, dots, hyphens and apostrophes.',
            'email.unique' => 'A faculty member with this e-mail address already exists.',
            'phone.regex' => 'Enter a valid 10-digit mobile number starting with 6, 7, 8 or 9.',
        ];
    }
}
