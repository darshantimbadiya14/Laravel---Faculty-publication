@extends('layouts.app')

@section('title', 'Import publications')

@section('content')
<h1 class="h3 mb-3">Import publications</h1>
<div class="card mb-3"><div class="card-body">
    <ol>
        <li><a href="{{ route('publications.import.template') }}">Download the CSV template</a> and replace the sample row with your data.</li>
        <li>Each employee code must already exist on the Faculty page. Write dates as YYYY-MM-DD.</li>
        <li>In Excel, save as "CSV UTF-8". One file may have up to 500 rows (2 MB).</li>
    </ol>
    <p class="small text-muted">Required columns: {{ implode(', ', $requiredColumns) }}</p>
    <form method="POST" action="{{ route('publications.import.store') }}" enctype="multipart/form-data">
        @csrf
        <label for="file" class="form-label">CSV file</label>
        <div class="input-group">
            <input type="file" id="file" name="file" accept=".csv" required class="form-control @error('file') is-invalid @enderror">
            <button class="btn btn-primary">Import</button>
        </div>
    </form>
</div></div>

@if (session('failures'))
    <div class="card border-warning">
        <div class="card-header">Rows that were not imported</div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Row</th><th>Title</th><th>Reason</th></tr></thead>
                <tbody>
                @foreach (session('failures') as $failure)
                    <tr>
                        <td>{{ $failure['row'] }}</td>
                        <td>{{ $failure['title'] }}</td>
                        <td>{{ implode(' ', $failure['errors']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
