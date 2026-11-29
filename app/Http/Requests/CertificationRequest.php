<?php

namespace App\Http\Requests;

use App\Models\Certification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CertificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // access is controlled by role middleware on the routes
    }

    public function rules(): array
    {
        $isCreate = $this->route('certification') === null;

        return [
            'certificate_name'     => ['required', 'string', 'min:3', 'max:150'],
            'employee_id'          => ['required', 'exists:employees,id'],
            'category_id'          => ['required', 'exists:categories,id'],
            'issuing_organization' => ['required', 'string', 'min:2', 'max:150'],
            'issue_date'           => ['required', 'date', 'before_or_equal:today'],
            'expiry_date'          => ['nullable', 'date', 'after:issue_date'],
            'status'               => ['nullable', Rule::in(Certification::STATUSES)],
            'certificate_file'     => [$isCreate ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'remove_file'          => ['nullable', 'boolean'],
            'description'          => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'certificate_name.required' => 'Certificate name is required.',
            'certificate_name.min'      => 'Certificate name must be at least 3 characters.',
            'certificate_name.max'      => 'Certificate name may not be longer than 150 characters.',

            'employee_id.required' => 'Please select the certificate holder.',
            'employee_id.exists'   => 'The selected holder does not exist.',

            'category_id.required' => 'Please select a category.',
            'category_id.exists'   => 'The selected category does not exist.',

            'issuing_organization.required' => 'Issuing organization is required.',

            'issue_date.required'        => 'Issue date is required.',
            'issue_date.date'            => 'Issue date must be a valid date.',
            'issue_date.before_or_equal' => 'Issue date cannot be in the future.',

            'expiry_date.date'  => 'Expiry date must be a valid date.',
            'expiry_date.after' => 'Expiry date must be after the issue date.',

            'status.in' => 'Please select a valid status.',

            'certificate_file.required' => 'Please upload the certificate file (PDF, JPG or PNG).',
            'certificate_file.mimes'    => 'Certificate file must be a PDF, JPG, JPEG or PNG.',
            'certificate_file.max'      => 'Certificate file may not be larger than 4 MB.',
            'certificate_file.file'     => 'The certificate file must be a valid file.',

            'description.max' => 'Description may not be longer than 1000 characters.',
        ];
    }
}
