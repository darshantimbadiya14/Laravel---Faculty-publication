@extends('layouts.app')

@section('title', 'Employees')

@section('content')
<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
            <form method="GET" class="d-flex gap-2">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, ID, email, department...">
                <button class="btn btn-primary">Search</button>
                <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary">Reset</a>
            </form>
            <a href="{{ route('employees.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add Employee</a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Employee</th><th>Employee ID</th><th>Department</th><th>Designation</th><th>Phone</th><th>Joined</th><th>Certs</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @forelse ($employees as $e)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if ($e->profile_image_url)
                                    <img src="{{ $e->profile_image_url }}" class="avatar" alt="">
                                @else
                                    <span class="avatar-initial">{{ $e->initial }}</span>
                                @endif
                                <div><a href="{{ route('employees.show', $e) }}" class="fw-semibold text-decoration-none">{{ $e->name }}</a>
                                    <div class="small text-muted">{{ $e->email }}</div></div>
                            </div>
                        </td>
                        <td>{{ $e->employee_code }}</td>
                        <td>{{ $e->department }}</td>
                        <td>{{ $e->designation }}</td>
                        <td>{{ $e->phone ?: '-' }}</td>
                        <td class="text-nowrap">{{ $e->joining_date->format('d-m-Y') }}</td>
                        <td><span class="badge text-bg-primary">{{ $e->certifications_count }}</span></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('employees.show', $e) }}" class="btn btn-sm btn-outline-info" title="View"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('employees.edit', $e) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form action="{{ route('employees.destroy', $e) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this employee?');">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-people fs-1 d-block"></i> No employees found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $employees->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection
