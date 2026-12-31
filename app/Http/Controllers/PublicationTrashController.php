<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PublicationTrashController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage', Publication::class);

        $publications = Publication::onlyTrashed()
            ->with('faculty')
            ->latest('deleted_at')
            ->paginate(10);

        return view('publications.trash', compact('publications'));
    }

    public function restore(Publication $publication): RedirectResponse
    {
        Gate::authorize('manage', Publication::class);
        abort_unless($publication->trashed(), 404);

        $publication->restore();

        return back()->with('success', 'Publication restored.');
    }

    public function destroy(Publication $publication): RedirectResponse
    {
        Gate::authorize('forceDelete', $publication);
        abort_unless($publication->trashed(), 404);

        $publication->forceDelete();

        return back()->with('success', 'Publication deleted permanently.');
    }
}
