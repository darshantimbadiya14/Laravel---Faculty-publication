@extends('layouts.app')

@section('title', $publication->title)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">{{ $publication->title }}</h1>
    <a href="{{ route('publications.index') }}" class="btn btn-outline-secondary">Back</a>
</div>
<div class="card"><div class="card-body">
    <dl class="row mb-0">
        <dt class="col-sm-3">Faculty</dt>
        <dd class="col-sm-9">
            <a href="{{ route('faculties.show', $publication->faculty) }}">{{ $publication->faculty->name }}</a>
        </dd>
        <dt class="col-sm-3">Type</dt><dd class="col-sm-9">{{ $publication->publication_type }}</dd>
        <dt class="col-sm-3">Journal / Venue</dt><dd class="col-sm-9">{{ $publication->venue }}</dd>
        <dt class="col-sm-3">Co-authors</dt><dd class="col-sm-9">{{ $publication->co_authors ?: '-' }}</dd>
        <dt class="col-sm-3">Date</dt><dd class="col-sm-9">{{ $publication->publication_date->format('d M Y') }}</dd>
        <dt class="col-sm-3">ISSN / ISBN</dt><dd class="col-sm-9">{{ $publication->issn_isbn ?: '-' }}</dd>
        <dt class="col-sm-3">DOI</dt><dd class="col-sm-9">{{ $publication->doi ?: '-' }}</dd>
        <dt class="col-sm-3">Indexing</dt><dd class="col-sm-9">{{ $publication->indexing }}</dd>
        <dt class="col-sm-3">Status</dt><dd class="col-sm-9">{{ $publication->status }}</dd>
        <dt class="col-sm-3">Online link</dt>
        <dd class="col-sm-9">
            @if ($publication->url)
                <a href="{{ $publication->url }}" target="_blank" rel="noopener">{{ $publication->url }}</a>
            @else - @endif
        </dd>
        <dt class="col-sm-3">Abstract</dt><dd class="col-sm-9">{{ $publication->abstract ?: '-' }}</dd>
    </dl>
</div></div>
@endsection
