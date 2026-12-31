@extends('layouts.app')

@section('title', 'Publication report')

@section('content')
<div class="d-flex justify-content-between align-items-start mb-3">
    <div>
        <h1 class="h3 mb-1">Faculty Publication Report</h1>
        <div class="text-muted">
            {{ now()->format('d M Y') }} &middot; {{ $groups->flatten(1)->count() }} publication(s)
            @foreach ($filters as $name => $value)
                &middot; {{ ucfirst($name) }}: {{ $value }}
            @endforeach
        </div>
    </div>
    <button type="button" class="btn btn-primary d-print-none" onclick="window.print()">Print / Save as PDF</button>
</div>

@forelse ($groups as $department => $publications)
    <h2 class="h5 mt-4">{{ $department }} ({{ $publications->count() }})</h2>
    <div class="card"><div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>#</th><th>Title and venue</th><th>Faculty</th><th>Type</th><th>Date</th><th>Indexing</th><th>Citations</th></tr></thead>
        <tbody>
        @foreach ($publications as $publication)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $publication->title }}<div class="small text-muted">{{ $publication->venue }}</div></td>
                <td>{{ $publication->faculty->name }}</td>
                <td>{{ $publication->publication_type }}</td>
                <td class="text-nowrap">{{ $publication->publication_date->format('M Y') }}</td>
                <td>{{ $publication->indexing }} {{ $publication->quartile }}</td>
                <td>{{ $publication->citations }}</td>
            </tr>
        @endforeach
        </tbody>
    </table></div></div>
@empty
    <p class="text-muted">No publications match these filters.</p>
@endforelse
@endsection
