@extends('layouts.app')

@section('title', 'Recycle bin')

@section('content')
<h1 class="h3 mb-3">Recycle bin</h1>
<div class="card"><div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Title</th><th>Faculty</th><th>Deleted</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @forelse ($publications as $publication)
            <tr>
                <td>{{ $publication->title }}</td>
                <td>{{ $publication->faculty->name }}</td>
                <td class="text-nowrap">{{ $publication->deleted_at->format('d M Y, h:i A') }}</td>
                <td class="text-end text-nowrap">
                    <form method="POST" action="{{ route('publications.restore', $publication) }}" class="d-inline">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-sm btn-outline-success">Restore</button>
                    </form>
                    @can('forceDelete', $publication)
                        <form method="POST" action="{{ route('publications.force-delete', $publication) }}" class="d-inline"
                              onsubmit="return confirm('Delete this publication and its PDF permanently? This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Delete permanently</button>
                        </form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted py-4">The recycle bin is empty.</td></tr>
        @endforelse
        </tbody>
    </table>
</div></div>
<div class="mt-3">{{ $publications->links() }}</div>
@endsection
