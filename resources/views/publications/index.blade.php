@extends('layouts.app')

@section('title', 'Publications')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Faculty Publications</h1>
    <a href="{{ route('publications.create') }}" class="btn btn-primary">+ Add Publication</a>
</div>

<div class="row g-2 mb-3">
    @foreach (\App\Models\Publication::TYPES as $type)
        <div class="col-6 col-md">
            <div class="card text-center">
                <div class="card-body py-2">
                    <div class="fs-4 fw-bold">{{ $totals[$type] ?? 0 }}</div>
                    <div class="small text-muted">{{ $type }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<form method="GET" action="{{ route('publications.index') }}" class="row g-2 mb-3">
    <div class="col-md-3">
        <input type="text" name="search" class="form-control" placeholder="Search title, venue, co-author"
               value="{{ request('search') }}">
    </div>
    <div class="col-md-2">
        <select name="faculty_id" class="form-select">
            <option value="">All faculty</option>
            @foreach ($faculties as $f)
                <option value="{{ $f->id }}" @selected(request('faculty_id') == $f->id)>{{ $f->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="type" class="form-select">
            <option value="">All types</option>
            @foreach (\App\Models\Publication::TYPES as $t)
                <option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="year" class="form-select">
            <option value="">All years</option>
            @foreach ($years as $y)
                <option value="{{ $y }}" @selected(request('year') == $y)>{{ $y }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <option value="">All status</option>
            @foreach (\App\Models\Publication::STATUSES as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-1 d-grid">
        <button class="btn btn-outline-primary">Filter</button>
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
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($publications as $publication)
                <tr>
                    <td>{{ $publications->firstItem() + $loop->index }}</td>
                    <td>
                        <a href="{{ route('publications.show', $publication) }}" class="text-decoration-none">
                            {{ $publication->title }}
                        </a>
                        <div class="small text-muted">{{ $publication->venue }}</div>
                    </td>
                    <td>{{ $publication->faculty->name }}</td>
                    <td>{{ $publication->publication_type }}</td>
                    <td>{{ $publication->publication_date->format('d M Y') }}</td>
                    <td><span class="badge text-bg-secondary">{{ $publication->status }}</span></td>
                    <td class="text-end">
                        <a href="{{ route('publications.edit', $publication) }}"
                           class="btn btn-sm btn-outline-secondary">Edit</a>
                        <form action="{{ route('publications.destroy', $publication) }}" method="POST"
                              class="d-inline" onsubmit="return confirm('Delete this publication?');">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No publications found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $publications->links() }}</div>
@endsection
