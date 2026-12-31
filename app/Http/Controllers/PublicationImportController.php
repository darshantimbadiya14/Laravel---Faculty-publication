<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicationRequest;
use App\Models\Faculty;
use App\Models\Publication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicationImportController extends Controller
{
    public const COLUMNS = [
        'employee_code', 'title', 'publication_type', 'venue', 'co_authors', 'publication_date',
        'volume', 'issue', 'pages', 'issn_isbn', 'doi', 'indexing', 'quartile', 'impact_factor',
        'citations', 'status', 'url', 'abstract',
    ];

    private const REQUIRED_COLUMNS = [
        'employee_code', 'title', 'publication_type', 'venue', 'publication_date', 'indexing', 'status',
    ];

    private const MAX_ROWS = 500;

    public function create(): View
    {
        Gate::authorize('manage', Publication::class);

        return view('publications.import', ['requiredColumns' => self::REQUIRED_COLUMNS]);
    }

    public function template(): StreamedResponse
    {
        Gate::authorize('manage', Publication::class);

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, self::COLUMNS, escape: '');
            fputcsv($out, [
                'MU-FCA-001', 'Sample Title of the Paper', 'Journal Article', 'Name of the Journal', 'R. Shah, K. Patel',
                '2025-06-15', '12', '3', '45-52', '0975-8887', '10.1000/sample.1', 'Scopus', 'Q2', '1.250', '4',
                'Published', 'https://example.com/paper', '',
            ], escape: '');
            fclose($out);
        }, 'publications-template.csv', ['Content-Type' => 'text/csv']);
    }

    /** Valid rows are saved. Every other row is reported with its line number and the reason. */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage', Publication::class);

        $request->validate(['file' => ['required', 'file', 'extensions:csv', 'mimes:csv,txt', 'max:2048']]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');

        try {
            $header = $this->readHeader($handle);
            $missing = array_diff(self::REQUIRED_COLUMNS, $header);

            if ($missing) {
                return back()->withErrors(['file' => 'Missing columns: '.implode(', ', $missing).'.']);
            }

            [$imported, $failures] = $this->importRows($handle, $header, $request);
        } finally {
            fclose($handle);
        }

        return back()
            ->with($imported ? 'success' : 'error', "{$imported} publication(s) imported, ".count($failures).' row(s) skipped.')
            ->with('failures', $failures);
    }

    /**
     * @param  resource  $handle
     * @return array<int, string>
     */
    private function readHeader($handle): array
    {
        return array_map(
            fn ($name) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $name))),
            fgetcsv($handle, escape: '') ?: []
        );
    }

    /**
     * @param  resource  $handle
     * @param  array<int, string>  $header
     * @return array{0: int, 1: array<int, array{row: int, title: string, errors: array<int, string>}>}
     */
    private function importRows($handle, array $header, Request $request): array
    {
        $facultyIds = Faculty::pluck('id', 'employee_code');
        $imported = 0;
        $failures = [];
        $row = 1;

        while (($values = fgetcsv($handle, escape: '')) !== false) {
            $row++;

            if (trim(implode('', $values)) === '') {
                continue;
            }

            if ($imported + count($failures) >= self::MAX_ROWS) {
                $failures[] = ['row' => $row, 'title' => '', 'errors' => ['Only '.self::MAX_ROWS.' rows can be imported at a time. The rest was not read.']];
                break;
            }

            $errors = $this->importRow($header, $values, $facultyIds, $request);

            if ($errors === []) {
                $imported++;
            } else {
                $titleColumn = array_search('title', $header, true);
                $failures[] = ['row' => $row, 'title' => mb_scrub((string) ($values[$titleColumn] ?? '')), 'errors' => $errors];
            }
        }

        return [$imported, $failures];
    }

    /**
     * @return array<int, string> the reasons the row was rejected
     */
    private function importRow(array $header, array $values, Collection $facultyIds, Request $request): array
    {
        if (count($values) !== count($header)) {
            return ['The number of values does not match the header.'];
        }

        if (! mb_check_encoding(implode('', $values), 'UTF-8')) {
            return ['The text is not UTF-8. Save the file as "CSV UTF-8" in Excel.'];
        }

        $data = array_intersect_key(array_combine($header, $values), array_flip(self::COLUMNS));
        $data = array_map(fn ($value) => trim((string) $value) === '' ? null : trim((string) $value), $data);

        if (! $facultyIds->has($data['employee_code'] ?? '')) {
            return ['No faculty member has the employee code "'.($data['employee_code'] ?? '').'".'];
        }

        $data['faculty_id'] = $facultyIds[$data['employee_code']];
        unset($data['employee_code']);
        $data = PublicationRequest::normalise($data);

        $validator = Validator::make(
            $data,
            PublicationRequest::recordRules($data),
            PublicationRequest::recordMessages(),
            PublicationRequest::recordAttributes()
        );

        if ($validator->fails()) {
            return $validator->errors()->all();
        }

        (new Publication($validator->validated()))->forceFill([
            'created_by' => $request->user()->id,
            'approval_status' => 'approved',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        return [];
    }
}
