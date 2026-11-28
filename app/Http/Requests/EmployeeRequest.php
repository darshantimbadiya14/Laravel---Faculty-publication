<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $employee = $this->route('employee'); // null on create

        $emailRules = ['required', 'email', 'max:150', Rule::unique('employees', 'email')->ignore($employee?->id)];

        // a login account is created when a password is typed (or already exists) -> e-mail must be free in users too
        if ($this->filled('password') || $employee?->user) {
            $emailRules[] = Rule::unique('users', 'email')->ignore($employee?->user?->id);
        }

        return [
            'employee_code' => ['required', 'string', 'max:30', Rule::unique('employees', 'employee_code')->ignore($employee?->id)],
            'name'          => ['required', 'string', 'min:3', 'max:100'],
            'email'         => $emailRules,
            'phone'         => ['nullable', 'regex:/^[0-9+\-\s]{7,20}$/'],
            'department'    => ['required', 'string', 'max:100'],
            'designation'   => ['required', 'string', 'max:100'],
            'joining_date'  => ['required', 'date', 'before_or_equal:today'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'password'      => ['nullable', 'string', 'min:6', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_code.required' => 'Employee ID is required.',
            'employee_code.unique'   => 'This Employee ID is already used.',
            'name.required'          => 'Employee name is required.',
            'name.min'               => 'Employee name must be at least 3 characters.',
            'email.required'         => 'Email is required.',
            'email.email'            => 'Please enter a valid email address.',
            'email.unique'           => 'This email address is already registered.',
            'phone.regex'            => 'Phone number may contain only digits, +, - and spaces (7 to 20 characters).',
            'department.required'    => 'Department is required.',
            'designation.required'   => 'Designation is required.',
            'joining_date.required'  => 'Joining date is required.',
            'joining_date.before_or_equal' => 'Joining date cannot be in the future.',
            'profile_image.image'    => 'Profile image must be an image file.',
            'profile_image.mimes'    => 'Profile image must be a JPG, JPEG or PNG file.',
            'profile_image.max'      => 'Profile image may not be larger than 2 MB.',
            'password.min'           => 'Password must be at least 6 characters.',
        ];
    }
}
