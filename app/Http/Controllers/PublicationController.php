<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicationRequest;
use App\Models\Faculty;
use App\Models\Publication;
use App\Support\Citation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PublicationController extends Controller
{
    public const FILTERS = ['search', 'type', 'status', 'indexing', 'approval', 'faculty_id', 'department', 'year'];

    public function index(Request $request): View
    {
        $user = $request->user();

        $publications = Publication::with('faculty')
            ->visibleTo($user)
            ->filter($request->only(self::FILTERS))
            ->sorted($request->query('sort'))
            ->paginate(10)
            ->withQueryString();

        $years = Publication::visibleTo($user)
            ->selectRaw(Publication::yearSql().' as year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        $totals = Publication::visibleTo($user)
            ->selectRaw('publication_type, COUNT(*) as total')
            ->groupBy('publication_type')
            ->pluck('total', 'publication_type');

        $faculties = Faculty::orderBy('name')->get(['id', 'name']);

        return view('publications.index', compact('publications', 'faculties', 'years', 'totals'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Publication::class);

        return view('publications.create', [
            'publication' => new Publication,
            'faculties' => $this->selectableFaculties($request),
        ]);
    }

    public function store(PublicationRequest $request): RedirectResponse
    {
        $publication = new Publication($this->recordData($request));
        $publication->created_by = $request->user()->id;
        $this->setApproval($publication, $request);
        $this->saveWithDocument($publication, $request);

        return redirect()->route('publications.show', $publication)
            ->with('success', $publication->isApproved()
                ? 'Publication added successfully.'
                : 'Publication submitted. It will be public after approval.');
    }

    public function show(Publication $publication): View
    {
        Gate::authorize('view', $publication);

        $publication->load(['faculty', 'reviewer']);

        return view('publications.show', [
            'publication' => $publication,
            'citations' => [
                'APA' => Citation::apa($publication),
                'IEEE' => Citation::ieee($publication),
                'BibTeX' => Citation::bibtex($publication),
            ],
        ]);
    }

    public function edit(Request $request, Publication $publication): View
    {
        Gate::authorize('update', $publication);

        return view('publications.edit', [
            'publication' => $publication,
            'faculties' => $this->selectableFaculties($request),
        ]);
    }

    public function update(PublicationRequest $request, Publication $publication): RedirectResponse
    {
        $publication->fill($this->recordData($request));

        // A change made by the faculty member has to be reviewed again.
        if (! $request->user()->canManagePublications()) {
            $this->setApproval($publication, $request);
        }

        $this->saveWithDocument($publication, $request);

        return redirect()->route('publications.show', $publication)
            ->with('success', $publication->isApproved()
                ? 'Publication updated successfully.'
                : 'Publication updated. It is waiting for approval.');
    }

    public function destroy(Publication $publication): RedirectResponse
    {
        Gate::authorize('delete', $publication);

        $publication->delete();

        return redirect()->route('publications.index')
            ->with('success', 'Publication moved to the recycle bin.');
    }

    private function recordData(PublicationRequest $request): array
    {
        return Arr::except($request->validated(), ['document', 'remove_document']);
    }

    private function selectableFaculties(Request $request): Collection
    {
        $user = $request->user();

        return Faculty::orderBy('name')
            ->when(! $user->canManagePublications(), fn ($q) => $q->whereKey($user->faculty_id))
            ->get(['id', 'name']);
    }

    private function setApproval(Publication $publication, Request $request): void
    {
        $approved = $request->user()->canManagePublications();

        $publication->forceFill([
            'approval_status' => $approved ? 'approved' : 'pending',
            'approval_remarks' => null,
            'reviewed_by' => $approved ? $request->user()->id : null,
            'reviewed_at' => $approved ? now() : null,
        ]);
    }

    /**
     * Save the record first and delete a replaced file only afterwards, so a failed save never loses a document.
     */
    private function saveWithDocument(Publication $publication, PublicationRequest $request): void
    {
        $oldPath = $publication->document_path;
        $newPath = null;

        if ($request->hasFile('document')) {
            $file = $request->file('document');
            $newPath = $file->store('publications');
            abort_if($newPath === false, 500, 'The document could not be stored.');

            $publication->forceFill([
                'document_path' => $newPath,
                'document_name' => mb_substr($file->getClientOriginalName(), -200),
            ]);
        } elseif ($request->boolean('remove_document')) {
            $publication->forceFill(['document_path' => null, 'document_name' => null]);
        }

        try {
            DB::transaction(fn () => $publication->save());
        } catch (\Throwable $e) {
            if ($newPath) {
                Storage::delete($newPath);
            }

            throw $e;
        }

        if ($oldPath && $oldPath !== $publication->document_path) {
            Storage::delete($oldPath);
        }
    }
}
