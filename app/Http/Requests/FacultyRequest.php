<?php

namespace App\Http\Requests;

use App\Models\Faculty;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FacultyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
            'phone' => ['nullable', 'digits:10'],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_code.unique' => 'This employee code is already registered.',
            'name.regex' => 'The name may contain only letters, spaces, dots, hyphens and apostrophes.',
            'email.unique' => 'A faculty member with this e-mail address already exists.',
            'phone.digits' => 'The phone number must be exactly 10 digits.',
        ];
    }
}
