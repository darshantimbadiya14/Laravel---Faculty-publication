@extends('layouts.app')

@section('title', $publication->title)

@section('content')
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-start mb-3">
    <h1 class="h4 mb-0">
        {{ $publication->title }}
        @include('partials.approval-badge', ['status' => $publication->approval_status])
    </h1>
    <div class="d-flex gap-2">
        @if ($publication->document_path)
            <a href="{{ route('publications.document', $publication) }}" class="btn btn-success"><i class="bi bi-download"></i> PDF</a>
        @endif
        @can('update', $publication)
            <a href="{{ route('publications.edit', $publication) }}" class="btn btn-outline-primary">Edit</a>
        @endcan
        <a href="{{ route('publications.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>
</div>

@if ($publication->approval_status === 'rejected')
    <div class="alert alert-danger">
        <strong>Rejected:</strong> {{ $publication->approval_remarks }}
        <div class="small">Edit the publication to submit it again.</div>
    </div>
@endif

@can('manage', \App\Models\Publication::class)
    @if ($publication->approval_status === 'pending')
        <div class="card border-warning mb-3"><div class="card-body">
            <h2 class="h6">Review this submission</h2>
            <form method="POST" action="{{ route('publications.review', $publication) }}">
                @csrf
                @method('PATCH')
                <label for="remarks" class="form-label">Remarks (required to reject)</label>
                <textarea id="remarks" name="remarks" rows="2" maxlength="500"
                          class="form-control mb-2 @error('remarks') is-invalid @enderror">{{ old('remarks') }}</textarea>
                <button name="decision" value="approved" class="btn btn-success">Approve</button>
                <button name="decision" value="rejected" class="btn btn-outline-danger">Reject</button>
            </form>
        </div></div>
    @endif
@endcan

@php
    $details = [
        'Type' => $publication->publication_type,
        'Journal / Venue' => $publication->venue,
        'Co-authors' => $publication->co_authors,
        'Date' => $publication->publication_date->format('d M Y'),
        'Volume / Issue / Pages' => collect([$publication->volume, $publication->issue, $publication->pages])->filter()->isEmpty()
            ? null
            : ($publication->volume ?: '-').' / '.($publication->issue ?: '-').' / '.($publication->pages ?: '-'),
        'ISSN / ISBN' => $publication->issn_isbn,
        'Indexing' => trim($publication->indexing.' '.$publication->quartile),
        'Impact factor' => $publication->impact_factor,
        'Citations' => $publication->citations,
        'Status' => $publication->status,
        'Reviewed by' => $publication->reviewer ? $publication->reviewer->name.', '.$publication->reviewed_at->format('d M Y') : null,
    ];
@endphp
<div class="card mb-3"><div class="card-body">
    <dl class="row mb-0">
        <dt class="col-sm-3">Faculty</dt>
        <dd class="col-sm-9">
            <a href="{{ route('faculties.show', $publication->faculty) }}">{{ $publication->faculty->name }}</a>
        </dd>
        @foreach ($details as $label => $value)
            <dt class="col-sm-3">{{ $label }}</dt><dd class="col-sm-9">{{ $value ?? '-' }}</dd>
        @endforeach
        <dt class="col-sm-3">DOI</dt>
        <dd class="col-sm-9">
            @if ($publication->doi)
                <a href="https://doi.org/{{ $publication->doi }}" target="_blank" rel="noopener">{{ $publication->doi }}</a>
            @else - @endif
        </dd>
        <dt class="col-sm-3">Online link</dt>
        <dd class="col-sm-9 text-break">
            @if ($publication->url)
                <a href="{{ $publication->url }}" target="_blank" rel="noopener">{{ $publication->url }}</a>
            @else - @endif
        </dd>
        <dt class="col-sm-3">Abstract</dt><dd class="col-sm-9">{{ $publication->abstract ?: '-' }}</dd>
    </dl>
</div></div>

<div class="card"><div class="card-body">
    <h2 class="h6">Cite this publication</h2>
    @foreach ($citations as $style => $text)
        <div class="d-flex justify-content-between align-items-center mt-3">
            <strong>{{ $style }}</strong>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-copy="cite-{{ $style }}">Copy</button>
        </div>
        <pre id="cite-{{ $style }}" class="bg-body-tertiary border rounded p-2 mb-0" style="white-space: pre-wrap">{{ $text }}</pre>
    @endforeach
</div></div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const source = document.getElementById(button.dataset.copy);
            try {
                await navigator.clipboard.writeText(source.textContent);
                button.textContent = 'Copied';
            } catch (error) {
                // Clipboard access needs https or localhost: select the text so Ctrl+C works.
                window.getSelection().selectAllChildren(source);
                button.textContent = 'Press Ctrl+C';
            }
            setTimeout(() => { button.textContent = 'Copy'; }, 2000);
        });
    });
</script>
@endpush
