<?php

namespace App\Http\Controllers;

use App\Http\Requests\FacultyRequest;
use App\Models\Faculty;
use App\Models\Publication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FacultyController extends Controller
{
    public function index(Request $request): View
    {
        $faculties = Faculty::withCount(['publications' => fn ($q) => $q->visibleTo($request->user())])
            ->when($request->query('search'), function ($q, $s) {
                $q->where(function ($w) use ($s) {
                    $w->where('name', 'like', "%{$s}%")
                        ->orWhere('employee_code', 'like', "%{$s}%")
                        ->orWhere('department', 'like', "%{$s}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('faculties.index', compact('faculties'));
    }

    public function create(): View
    {
        Gate::authorize('create', Faculty::class);

        return view('faculties.create', ['faculty' => new Faculty]);
    }

    public function store(FacultyRequest $request): RedirectResponse
    {
        Faculty::create($request->validated());

        return redirect()->route('faculties.index')
            ->with('success', 'Faculty member added successfully.');
    }

    public function show(Request $request, Faculty $faculty): View
    {
        $publications = $faculty->publications()
            ->visibleTo($request->user())
            ->latest('publication_date')
            ->paginate(10);

        $approved = $faculty->publications()->where('approval_status', 'approved');

        $stats = [
            'Approved publications' => (clone $approved)->count(),
            'Citations' => (int) (clone $approved)->sum('citations'),
            'h-index' => $faculty->hIndex(),
            'Scopus / Web of Science' => (clone $approved)->whereIn('indexing', ['Scopus', 'Web of Science'])->count(),
        ];

        $faculty->load('user');

        return view('faculties.show', compact('faculty', 'publications', 'stats'));
    }

    public function edit(Faculty $faculty): View
    {
        Gate::authorize('update', $faculty);

        return view('faculties.edit', compact('faculty'));
    }

    public function update(FacultyRequest $request, Faculty $faculty): RedirectResponse
    {
        $faculty->update($request->validated());

        return redirect()->route('faculties.index')
            ->with('success', 'Faculty details updated successfully.');
    }

    public function destroy(Faculty $faculty): RedirectResponse
    {
        Gate::authorize('delete', $faculty);

        // The database would silently delete the publications too, including those in the recycle bin.
        if (Publication::withTrashed()->whereBelongsTo($faculty)->exists()) {
            return back()->with('error', 'This faculty member still has publications (or some in the recycle bin). Remove those first.');
        }

        DB::transaction(function () use ($faculty) {
            $faculty->user?->delete();
            $faculty->delete();
        });

        return redirect()->route('faculties.index')
            ->with('success', 'Faculty member deleted.');
    }
}
