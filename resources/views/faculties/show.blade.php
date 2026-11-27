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

<h2 class="h5">Publications ({{ $publications->total() }})</h2>
<ul class="list-group mb-3">
    @forelse ($publications as $p)
        <li class="list-group-item">
            <a href="{{ route('publications.show', $p) }}">{{ $p->title }}</a>
            <div class="small text-muted">
                {{ $p->publication_type }} &middot; {{ $p->venue }} &middot; {{ $p->publication_date->format('M Y') }}
            </div>
        </li>
    @empty
        <li class="list-group-item text-muted">No publications recorded yet.</li>
    @endforelse
</ul>
{{ $publications->links() }}
@endsection
