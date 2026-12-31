<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use App\Support\SimpleXlsx;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Exports exactly what the listing page shows: same visibility, filters and sort order.
 */
class PublicationExportController extends Controller
{
    public function excel(Request $request): BinaryFileResponse
    {
        $rows = $this->query($request)->get()->map(fn (Publication $p) => [
            $p->faculty->employee_code,
            $p->faculty->name,
            $p->faculty->department,
            $p->title,
            $p->publication_type,
            $p->venue,
            $p->co_authors,
            $p->publication_date->format('Y-m-d'),
            $p->volume,
            $p->issue,
            $p->pages,
            $p->issn_isbn,
            $p->doi,
            $p->indexing,
            $p->quartile,
            $p->impact_factor === null ? '' : (float) $p->impact_factor,
            $p->citations,
            $p->status,
            ucfirst($p->approval_status),
        ])->all();

        $path = tempnam(sys_get_temp_dir(), 'pub');

        SimpleXlsx::create($path, [
            'Employee code', 'Faculty', 'Department', 'Title', 'Type', 'Venue', 'Co-authors', 'Date',
            'Volume', 'Issue', 'Pages', 'ISSN / ISBN', 'DOI', 'Indexing', 'Quartile', 'Impact factor',
            'Citations', 'Status', 'Approval',
        ], $rows, 'Publications');

        return response()
            ->download($path, 'publications-'.now()->format('Y-m-d').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }

    /** Print-friendly report. The browser's print dialog can save it as a PDF. */
    public function report(Request $request): View
    {
        return view('publications.report', [
            'groups' => $this->query($request)->get()->groupBy(fn (Publication $p) => $p->faculty->department)->sortKeys(),
            'filters' => array_filter($request->only(['search', 'type', 'status', 'indexing', 'approval', 'department', 'year'])),
        ]);
    }

    private function query(Request $request): Builder
    {
        return Publication::with('faculty')
            ->visibleTo($request->user())
            ->filter($request->only(PublicationController::FILTERS))
            ->sorted($request->query('sort'));
    }
}
