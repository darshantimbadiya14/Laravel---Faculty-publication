@extends('layouts.app')

@section('title', 'Employee Profile')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body text-center">
                @if ($employee->profile_image_url)
                    <img src="{{ $employee->profile_image_url }}" class="rounded-circle mb-2" style="width:110px;height:110px;object-fit:cover" alt="">
                @else
                    <span class="avatar-initial mb-2" style="width:110px;height:110px;font-size:2.5rem">{{ $employee->initial }}</span>
                @endif
                <h5 class="mb-0">{{ $employee->name }}</h5>
                <div class="text-muted">{{ $employee->designation }} &middot; {{ $employee->department }}</div>
            </div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Employee ID</span>{{ $employee->employee_code }}</li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Email</span>{{ $employee->email }}</li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Phone</span>{{ $employee->phone ?: '-' }}</li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Joined</span>{{ $employee->joining_date->format('d-m-Y') }}</li>
                <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Login</span>{{ $employee->user ? 'Enabled' : 'Not created' }}</li>
            </ul>
            <div class="card-body d-flex gap-2">
                <a href="{{ route('employees.edit', $employee) }}" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-pencil"></i> Edit</a>
                <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary btn-sm flex-fill">Back</a>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <strong><i class="bi bi-award"></i> Certifications ({{ $certifications->count() }})</strong>
                <a href="{{ route('certifications.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Add</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Certificate</th><th>Category</th><th>Expiry</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($certifications as $c)
                        <tr>
                            <td><a href="{{ route('certifications.show', $c) }}" class="fw-semibold text-decoration-none">{{ $c->certificate_name }}</a>
                                <div class="small text-muted">{{ $c->certificate_number }}</div></td>
                            <td>{{ $c->category->name }}</td>
                            <td>{{ $c->expiry_date?->format('d-m-Y') ?? 'No expiry' }}</td>
                            <td>@include('partials.status-badge', ['c' => $c])</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No certifications for this employee.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
