@extends('layouts.app')

@section('title', 'Trash')

@section('content')
<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
            <div class="text-muted"><i class="bi bi-trash3"></i> Deleted certifications. Restore them any time, or delete permanently.</div>
            <form method="GET" class="d-flex gap-2">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search...">
                <button class="btn btn-sm btn-primary">Search</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Certificate</th><th>Holder</th><th>Category</th><th>Deleted on</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @forelse ($certifications as $c)
                    <tr>
                        <td class="fw-semibold">{{ $c->certificate_name }}<div class="small text-muted">{{ $c->certificate_number }}</div></td>
                        <td>{{ $c->employee?->name }}</td>
                        <td>{{ $c->category?->name }}</td>
                        <td>{{ $c->deleted_at->format('d-m-Y h:i A') }}</td>
                        <td class="text-end text-nowrap">
                            <form action="{{ route('certifications.restore', $c->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-success"><i class="bi bi-arrow-counterclockwise"></i> Restore</button>
                            </form>
                            <form action="{{ route('certifications.force-delete', $c->id) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Delete permanently? This cannot be undone.');">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-octagon"></i> Delete Forever</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-5"><i class="bi bi-trash3 fs-1 d-block"></i> Trash is empty.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $certifications->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection
