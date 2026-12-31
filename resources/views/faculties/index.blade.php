@extends('layouts.app')

@section('title', 'Faculty')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Faculty Members</h1>
    @can('create', \App\Models\Faculty::class)
        <a href="{{ route('faculties.create') }}" class="btn btn-primary">+ Add Faculty</a>
    @endcan
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="search" class="form-control"
               placeholder="Search name, employee code, department" value="{{ request('search') }}">
    </div>
    <div class="col-auto"><button class="btn btn-outline-primary">Search</button></div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Code</th><th>Name</th><th>Department</th><th>Designation</th>
                <th class="text-center">Publications</th><th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($faculties as $faculty)
            <tr>
                <td>{{ $faculty->employee_code }}</td>
                <td><a href="{{ route('faculties.show', $faculty) }}" class="text-decoration-none">{{ $faculty->name }}</a></td>
                <td>{{ $faculty->department }}</td>
                <td>{{ $faculty->designation }}</td>
                <td class="text-center">{{ $faculty->publications_count }}</td>
                <td class="text-end">
                    @can('update', $faculty)
                    <a href="{{ route('faculties.edit', $faculty) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                    @endcan
                    @can('delete', $faculty)
                    <form action="{{ route('faculties.destroy', $faculty) }}" method="POST" class="d-inline"
                          onsubmit="return confirm('Delete this faculty member and their login?');">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No faculty members found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div></div>

<div class="mt-3">{{ $faculties->links() }}</div>
@endsection
