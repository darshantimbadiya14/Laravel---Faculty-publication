@extends('layouts.app')

@section('title', $faculty->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">{{ $faculty->name }}</h1>
    <a href="{{ route('faculties.index') }}" class="btn btn-outline-secondary">Back</a>
</div>

<div class="card mb-4"><div class="card-body">
    <dl class="row mb-0">
        <dt class="col-sm-3">Employee code</dt><dd class="col-sm-9">{{ $faculty->employee_code }}</dd>
        <dt class="col-sm-3">E-mail</dt><dd class="col-sm-9">{{ $faculty->email }}</dd>
        <dt class="col-sm-3">Phone</dt><dd class="col-sm-9">{{ $faculty->phone ?: '-' }}</dd>
        <dt class="col-sm-3">Department</dt><dd class="col-sm-9">{{ $faculty->department }}</dd>
        <dt class="col-sm-3">Designation</dt><dd class="col-sm-9">{{ $faculty->designation }}</dd>
    </dl>
</div></div>

<div class="row g-3 mb-4">
    @foreach ($stats as $label => $value)
        <div class="col-6 col-md-3">
            <div class="card card-lift text-center h-100"><div class="card-body py-2">
                <div class="fs-4 fw-bold">{{ $value }}</div>
                <div class="small text-muted">{{ $label }}</div>
            </div></div>
        </div>
    @endforeach
</div>

<h2 class="h5">Publications ({{ $publications->total() }})</h2>
<ul class="list-group mb-3">
    @forelse ($publications as $p)
        <li class="list-group-item">
            <a href="{{ route('publications.show', $p) }}">{{ $p->title }}</a>
            @include('partials.approval-badge', ['status' => $p->approval_status])
            <div class="small text-muted">
                {{ $p->publication_type }} &middot; {{ $p->venue }} &middot; {{ $p->publication_date->format('M Y') }}
            </div>
        </li>
    @empty
        <li class="list-group-item text-muted">No publications recorded yet.</li>
    @endforelse
</ul>
{{ $publications->links() }}

@can('manageLogin', $faculty)
<div class="card mt-4"><div class="card-body">
    <h2 class="h6">{{ $faculty->user ? 'Reset login password' : 'Create login' }}</h2>
    <p class="small text-muted">The login e-mail is {{ $faculty->user->email ?? $faculty->email }}. Use at least 8 characters with letters and numbers.</p>
    <form method="POST" action="{{ route('faculties.login', $faculty) }}" class="row g-2">
        @csrf
        @method('PUT')
        <div class="col-md-4">
            <input type="password" name="password" placeholder="Password" aria-label="Password" autocomplete="new-password"
                   class="form-control @error('password') is-invalid @enderror">
        </div>
        <div class="col-md-4">
            <input type="password" name="password_confirmation" placeholder="Repeat password" aria-label="Repeat password"
                   autocomplete="new-password" class="form-control">
        </div>
        <div class="col-auto"><button class="btn btn-primary">Save login</button></div>
    </form>
</div></div>
@endcan
@endsection
