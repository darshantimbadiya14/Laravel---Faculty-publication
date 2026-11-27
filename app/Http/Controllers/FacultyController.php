<?php

namespace App\Http\Controllers;

use App\Http\Requests\FacultyRequest;
use App\Models\Faculty;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacultyController extends Controller
{
    public function index(Request $request): View
    {
        $faculties = Faculty::withCount('publications')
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
        return view('faculties.create', ['faculty' => new Faculty()]);
    }

    public function store(FacultyRequest $request): RedirectResponse
    {
        Faculty::create($request->validated());

        return redirect()->route('faculties.index')
            ->with('success', 'Faculty member added successfully.');
    }

    public function show(Faculty $faculty): View
    {
        $publications = $faculty->publications()
            ->latest('publication_date')
            ->paginate(10);

        return view('faculties.show', compact('faculty', 'publications'));
    }

    public function edit(Faculty $faculty): View
    {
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
        $faculty->delete();

        return redirect()->route('faculties.index')
            ->with('success', 'Faculty member and related publications deleted.');
    }
}
