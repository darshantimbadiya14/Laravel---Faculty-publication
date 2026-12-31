<?php

namespace App\Http\Requests;

use App\Models\Publication;
use App\Rules\IssnOrIsbn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $publication = $this->route('publication');

        return $publication
            ? $this->user()->can('update', $publication)
            : $this->user()->can('create', Publication::class);
    }

    protected function prepareForValidation(): void
    {
        $input = self::normalise($this->only(['title', 'doi', 'citations']));

        // Faculty users can only record their own publications.
        if (! $this->user()->canManagePublications()) {
            $input['faculty_id'] = $this->user()->faculty_id;
        }

        $this->merge($input);
    }

    public function rules(): array
    {
        return self::recordRules($this->all(), $this->route('publication')) + [
            'document' => ['nullable', 'file', 'mimes:pdf', 'extensions:pdf', 'max:10240'],
            'remove_document' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Clean up values before validation: extra spaces in the title, a pasted DOI link, empty citations.
     */
    public static function normalise(array $input): array
    {
        if (is_string($input['title'] ?? null)) {
            $input['title'] = preg_replace('/\s+/u', ' ', trim($input['title'])) ?? $input['title'];
        }

        if (is_string($input['doi'] ?? null)) {
            $doi = preg_replace('~^(https?://(dx\.)?doi\.org/|doi:\s*)~i', '', trim($input['doi']));
            $input['doi'] = $doi === '' ? null : strtolower($doi);
        }

        $input['citations'] = ($input['citations'] ?? '') === '' ? 0 : $input['citations'];

        return $input;
    }

    /**
     * Validation rules for one record. Shared by the form and the CSV import.
     */
    public static function recordRules(array $input, ?Publication $publication = null): array
    {
        $isPublished = ($input['status'] ?? null) === 'Published';

        return [
            'faculty_id' => ['required', 'integer', 'exists:faculties,id'],
            'title' => [
                'required', 'string', 'min:5', 'max:255',
                Rule::unique('publications', 'title')
                    ->where('faculty_id', $input['faculty_id'] ?? null)
                    ->ignore($publication),
            ],
            'publication_type' => ['required', Rule::in(Publication::TYPES)],
            'venue' => ['required', 'string', 'max:255'],
            'co_authors' => ['nullable', 'string', 'max:500'],
            'publication_date' => [
                'required', 'date_format:Y-m-d', 'after_or_equal:1950-01-01',
                $isPublished ? 'before_or_equal:today' : 'before_or_equal:+2 years',
            ],
            'volume' => ['nullable', 'string', 'max:20'],
            'issue' => ['nullable', 'string', 'max:20'],
            'pages' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z]?\d+(\s*[-\x{2013}]\s*[A-Za-z]?\d+)?$/u'],
            'issn_isbn' => ['nullable', 'string', 'max:20', new IssnOrIsbn],
            'doi' => [
                'nullable', 'string', 'max:255', 'regex:/^10\.\d{4,9}\/\S+$/',
                Rule::unique('publications', 'doi')->ignore($publication),
            ],
            'indexing' => ['required', Rule::in(Publication::INDEXING)],
            'quartile' => ['nullable', 'prohibited_unless:indexing,Scopus,Web of Science', Rule::in(Publication::QUARTILES)],
            'impact_factor' => ['nullable', 'numeric', 'min:0', 'max:999.999', 'decimal:0,3'],
            'citations' => ['required', 'integer', 'min:0', 'max:1000000'],
            'status' => ['required', Rule::in(Publication::STATUSES)],
            'url' => ['nullable', 'url:http,https', 'max:255'],
            'abstract' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function messages(): array
    {
        return self::recordMessages() + [
            'document.mimes' => 'The document must be a PDF file.',
            'document.extensions' => 'The document must be a PDF file.',
            'document.max' => 'The PDF may not be larger than 10 MB.',
        ];
    }

    public static function recordMessages(): array
    {
        return [
            'faculty_id.required' => 'Please select the faculty member.',
            'faculty_id.exists' => 'The selected faculty member does not exist.',
            'title.unique' => 'This faculty member already has a publication with the same title (check the recycle bin too).',
            'publication_date.date_format' => 'Enter the publication date as YYYY-MM-DD.',
            'publication_date.before_or_equal' => 'A published record cannot have a future date. Other records may be dated up to 2 years ahead.',
            'pages.regex' => 'Enter pages as a number or a range, for example 45-52.',
            'doi.regex' => 'Enter a valid DOI, for example 10.1000/xyz123.',
            'doi.unique' => 'A publication with this DOI is already recorded (check the recycle bin too).',
            'quartile.prohibited_unless' => 'A quartile applies only to Scopus or Web of Science publications.',
        ];
    }

    public function attributes(): array
    {
        return self::recordAttributes();
    }

    public static function recordAttributes(): array
    {
        return [
            'faculty_id' => 'faculty member',
            'venue' => 'journal / conference / publisher',
            'co_authors' => 'co-authors',
            'url' => 'online link',
            'publication_type' => 'publication type',
            'publication_date' => 'publication date',
            'impact_factor' => 'impact factor',
            'issn_isbn' => 'ISSN / ISBN',
            'doi' => 'DOI',
        ];
    }
}
