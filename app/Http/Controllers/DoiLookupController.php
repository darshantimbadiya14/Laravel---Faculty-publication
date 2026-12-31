<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicationRequest;
use App\Models\Publication;
use App\Support\Crossref;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DoiLookupController extends Controller
{
    /** Used by the "Fetch details" button on the publication form. */
    public function __invoke(Request $request): JsonResponse
    {
        Gate::authorize('create', Publication::class);

        $doi = PublicationRequest::normalise(['doi' => $request->query('doi')])['doi'];

        if (! is_string($doi) || strlen($doi) > 255 || ! preg_match('/^10\.\d{4,9}\/\S+$/', $doi)) {
            return response()->json(['message' => 'Enter a valid DOI, for example 10.1000/xyz123.'], 422);
        }

        try {
            $details = Crossref::find($doi);
        } catch (ConnectionException|RequestException) {
            return response()->json(['message' => 'The DOI service is not reachable right now. Please fill in the details yourself.'], 503);
        }

        return $details
            ? response()->json($details)
            : response()->json(['message' => 'No publication was found for this DOI.'], 404);
    }
}
