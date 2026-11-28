<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $category = $this->route('category'); // null on create

        return [
            'name'        => ['required', 'string', 'min:2', 'max:100', Rule::unique('categories', 'name')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'status'      => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Category name is required.',
            'name.min'      => 'Category name must be at least 2 characters.',
            'name.unique'   => 'This category already exists.',
            'description.max' => 'Description may not be longer than 500 characters.',
            'status.required' => 'Please select a status.',
            'status.in'       => 'Status must be Active or Inactive.',
        ];
    }
}
