<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PublicationReviewController extends Controller
{
    /** Approve or reject a submission. A rejection must say why. */
    public function __invoke(Request $request, Publication $publication): RedirectResponse
    {
        Gate::authorize('manage', Publication::class);

        $review = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'remarks' => ['nullable', 'required_if:decision,rejected', 'string', 'min:5', 'max:500'],
        ], [
            'remarks.required_if' => 'Please tell the faculty member why the publication is rejected.',
        ]);

        $publication->forceFill([
            'approval_status' => $review['decision'],
            'approval_remarks' => $review['remarks'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        return back()->with('success', "Publication {$review['decision']}.");
    }
}
