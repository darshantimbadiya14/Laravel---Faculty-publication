@extends('layouts.app')

@section('title', 'Publications')

@section('content')
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Faculty Publications</h1>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('publications.export', request()->query()) }}" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-excel"></i> Excel
        </a>
        <a href="{{ route('publications.report', request()->query()) }}" class="btn btn-outline-secondary">
            <i class="bi bi-printer"></i> Print / PDF
        </a>
        @can('create', \App\Models\Publication::class)
            <a href="{{ route('publications.create') }}" class="btn btn-primary">+ Add Publication</a>
        @endcan
    </div>
</div>

<div class="row g-2 mb-3">
    @foreach (\App\Models\Publication::TYPES as $type)
        <div class="col-6 col-md">
            <div class="card card-lift text-center h-100">
                <div class="card-body py-2">
                    <div class="fs-4 fw-bold">{{ $totals[$type] ?? 0 }}</div>
                    <div class="small text-muted">{{ $type }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

@php
    $selects = [
        'department' => ['All departments', \App\Models\Faculty::DEPARTMENTS],
        'type' => ['All types', \App\Models\Publication::TYPES],
        'indexing' => ['All indexing', \App\Models\Publication::INDEXING],
        'year' => ['All years', $years],
        'status' => ['All status', \App\Models\Publication::STATUSES],
        'approval' => ['All approvals', \App\Models\Publication::APPROVAL_STATUSES],
    ];
@endphp
<form method="GET" action="{{ route('publications.index') }}" class="card card-body mb-3">
    <div class="row g-2">
        <div class="col-md-6">
            <input type="search" name="search" class="form-control" aria-label="Search"
                   placeholder="Search title, venue, author, DOI" value="{{ request('search') }}">
        </div>
        <div class="col-md-3">
            <select name="faculty_id" class="form-select" aria-label="Faculty">
                <option value="">All faculty</option>
                @foreach ($faculties as $f)
                    <option value="{{ $f->id }}" @selected(request('faculty_id') == $f->id)>{{ $f->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="sort" class="form-select" aria-label="Sort by">
                @foreach (\App\Models\Publication::SORTS as $key => [$label])
                    <option value="{{ $key }}" @selected(request('sort') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        @foreach ($selects as $name => [$all, $options])
            <div class="col-6 col-md-2">
                <select name="{{ $name }}" class="form-select" aria-label="{{ ucfirst($name) }}">
                    <option value="">{{ $all }}</option>
                    @foreach ($options as $option)
                        <option value="{{ $option }}" @selected(request($name) == $option)>{{ ucfirst($option) }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary">Filter</button>
            <a href="{{ route('publications.index') }}" class="btn btn-outline-secondary">Clear</a>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Title</th>
                    <th>Faculty</th>
                    <th>Type</th>
                    <th>Date</th>
                    <th>Indexing</th>
                    <th class="text-end">Citations</th>
                    <th>Approval</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($publications as $publication)
                <tr>
                    <td>{{ $publications->firstItem() + $loop->index }}</td>
                    <td>
                        <a href="{{ route('publications.show', $publication) }}" class="text-decoration-none">{{ $publication->title }}</a>
                        @if ($publication->document_path)
                            <i class="bi bi-paperclip" title="PDF attached"></i>
                        @endif
                        <div class="small text-muted">{{ $publication->venue }} &middot; {{ $publication->status }}</div>
                    </td>
                    <td>{{ $publication->faculty->name }}</td>
                    <td>{{ $publication->publication_type }}</td>
                    <td class="text-nowrap">{{ $publication->publication_date->format('d M Y') }}</td>
                    <td>{{ $publication->indexing }} {{ $publication->quartile }}</td>
                    <td class="text-end">{{ $publication->citations }}</td>
                    <td>@include('partials.approval-badge', ['status' => $publication->approval_status])</td>
                    <td class="text-end text-nowrap">
                        @can('update', $publication)
                            <a href="{{ route('publications.edit', $publication) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <form action="{{ route('publications.destroy', $publication) }}" method="POST"
                                  class="d-inline" onsubmit="return confirm('Move this publication to the recycle bin?');">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-4">No publications found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $publications->links() }}</div>
@endsection
