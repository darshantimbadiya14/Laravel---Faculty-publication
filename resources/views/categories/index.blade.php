@extends('layouts.app')

@section('title', 'Categories')

@section('content')
<div class="row g-4">
    {{-- ============ Add / Edit form ============ --}}
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white">
                <strong><i class="bi {{ $editing ? 'bi-pencil-square' : 'bi-plus-circle' }}"></i> {{ $editing ? 'Edit Category' : 'Add Category' }}</strong>
            </div>
            <div class="card-body">
                <form method="POST" novalidate
                      action="{{ $editing ? route('categories.update', $editing) : route('categories.store') }}">
                    @csrf
                    @if ($editing) @method('PUT') @endif

                    <div class="mb-3">
                        <label for="name" class="form-label">Category Name <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $editing?->name) }}">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Category Description</label>
                        <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description', $editing?->description) }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                            @foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $v => $l)
                                <option value="{{ $v }}" @selected(old('status', $editing?->status ?? 'active') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <button class="btn btn-primary" type="submit"><i class="bi bi-save"></i> {{ $editing ? 'Update' : 'Save' }}</button>
                    @if ($editing)<a href="{{ route('categories.index') }}" class="btn btn-light">Cancel</a>@endif
                </form>
            </div>
        </div>
    </div>

    {{-- ============ Listing ============ --}}
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <form method="GET" class="d-flex gap-2 mb-3">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search category...">
                    <button class="btn btn-primary">Search</button>
                    <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Reset</a>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>#</th><th>Name</th><th>Description</th><th>Certs</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                        @forelse ($categories as $cat)
                            <tr>
                                <td>{{ $categories->firstItem() + $loop->index }}</td>
                                <td class="fw-semibold">{{ $cat->name }}</td>
                                <td class="text-muted">{{ \Illuminate\Support\Str::limit($cat->description, 50) ?: '-' }}</td>
                                <td><span class="badge text-bg-primary">{{ $cat->certifications_count }}</span></td>
                                <td><span class="badge text-bg-{{ $cat->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($cat->status) }}</span></td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('categories.index', ['edit' => $cat->id]) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <form action="{{ route('categories.destroy', $cat) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this category?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5"><i class="bi bi-tags fs-1 d-block"></i> No categories found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $categories->links('pagination::bootstrap-5') }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
