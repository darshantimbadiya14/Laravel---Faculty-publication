<?php

namespace App\Http\Requests;

use App\Models\Publication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $publication = $this->route('publication');

        return [
            'faculty_id' => ['required', 'integer', 'exists:faculties,id'],
            'title' => [
                'required', 'string', 'min:5', 'max:255',
                Rule::unique('publications', 'title')
                    ->where('faculty_id', $this->input('faculty_id'))
                    ->ignore($publication),
            ],
            'publication_type' => ['required', Rule::in(Publication::TYPES)],
            'venue' => ['required', 'string', 'max:255'],
            'co_authors' => ['nullable', 'string', 'max:500'],
            'publication_date' => ['required', 'date', 'before_or_equal:today'],
            'issn_isbn' => ['nullable', 'regex:/^[0-9Xx-]{8,17}$/'],
            'doi' => [
                'nullable', 'max:255', 'regex:/^10\.\d{4,9}\/\S+$/',
                Rule::unique('publications', 'doi')->ignore($publication),
            ],
            'indexing' => ['required', Rule::in(Publication::INDEXING)],
            'status' => ['required', Rule::in(Publication::STATUSES)],
            'url' => ['nullable', 'url', 'max:255'],
            'abstract' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function messages(): array
    {
        return [
            'faculty_id.required' => 'Please select the faculty member.',
            'faculty_id.exists' => 'The selected faculty member does not exist.',
            'title.unique' => 'This faculty member already has a publication with the same title.',
            'publication_date.before_or_equal' => 'The publication date cannot be in the future.',
            'issn_isbn.regex' => 'Enter a valid ISSN / ISBN (digits, X and hyphens only, 8 to 17 characters).',
            'doi.regex' => 'Enter a valid DOI, for example 10.1000/xyz123.',
            'doi.unique' => 'A publication with this DOI is already recorded.',
        ];
    }

    public function attributes(): array
    {
        return [
            'faculty_id' => 'faculty member',
            'venue' => 'journal / conference / publisher',
            'co_authors' => 'co-authors',
            'url' => 'online link',
            'publication_type' => 'publication type',
            'publication_date' => 'publication date',
            'issn_isbn' => 'ISSN / ISBN',
            'doi' => 'DOI',
        ];
    }
}
