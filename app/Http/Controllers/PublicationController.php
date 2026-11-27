<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicationRequest;
use App\Models\Faculty;
use App\Models\Publication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicationController extends Controller
{
    public function index(Request $request): View
    {
        $publications = Publication::with('faculty')
            ->filter($request->only(['search', 'type', 'status', 'faculty_id', 'year']))
            ->latest('publication_date')
            ->paginate(10)
            ->withQueryString();

        $faculties = Faculty::orderBy('name')->get(['id', 'name']);

        $years = Publication::selectRaw('YEAR(publication_date) as year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        $totals = Publication::selectRaw('publication_type, COUNT(*) as total')
            ->groupBy('publication_type')
            ->pluck('total', 'publication_type');

        return view('publications.index', compact('publications', 'faculties', 'years', 'totals'));
    }

    public function create(): View
    {
        return view('publications.create', [
            'publication' => new Publication(),
            'faculties' => Faculty::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(PublicationRequest $request): RedirectResponse
    {
        Publication::create($request->validated());

        return redirect()->route('publications.index')
            ->with('success', 'Publication added successfully.');
    }

    public function show(Publication $publication): View
    {
        $publication->load('faculty');

        return view('publications.show', compact('publication'));
    }

    public function edit(Publication $publication): View
    {
        return view('publications.edit', [
            'publication' => $publication,
            'faculties' => Faculty::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(PublicationRequest $request, Publication $publication): RedirectResponse
    {
        $publication->update($request->validated());

        return redirect()->route('publications.index')
            ->with('success', 'Publication updated successfully.');
    }

    public function destroy(Publication $publication): RedirectResponse
    {
        $publication->delete();

        return redirect()->route('publications.index')
            ->with('success', 'Publication deleted successfully.');
    }
}
