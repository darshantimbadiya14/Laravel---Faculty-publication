<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicationDocumentController extends Controller
{
    public function __invoke(Publication $publication): StreamedResponse
    {
        Gate::authorize('view', $publication);

        abort_unless($publication->document_path && Storage::exists($publication->document_path), 404);

        return Storage::download($publication->document_path, $publication->document_name);
    }
}
