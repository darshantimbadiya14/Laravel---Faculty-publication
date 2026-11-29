@extends('layouts.app')

@php
    $editing = $certification->exists;
    $isAdmin = auth()->user()->isAdmin();
@endphp

@section('title', $editing ? 'Edit Certification' : 'Add Certification')

@section('content')
<div class="card">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            <i class="bi {{ $editing ? 'bi-pencil-square' : 'bi-plus-circle' }}"></i>
            {{ $editing ? 'Edit Certification' : 'Add New Certification' }}
        </h5>
        <a href="{{ $editing ? route('certifications.show', $certification) : route('certifications.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <div class="card-body">
        <form method="POST" enctype="multipart/form-data" novalidate
              action="{{ $editing ? route('certifications.update', $certification) : route('certifications.store') }}">
            @csrf
            @if ($editing) @method('PUT') @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong><i class="bi bi-exclamation-triangle-fill"></i> Please fix the following errors:</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Certificate Number</label>
                    <input type="text" class="form-control bg-light" value="{{ $nextNumber }}" readonly>
                    <div class="form-text">{{ $editing ? 'Cannot be changed.' : 'Generated automatically when you save.' }}</div>
                </div>

                <div class="col-md-8">
                    <label for="certificate_name" class="form-label">Certificate Name <span class="text-danger">*</span></label>
                    <input type="text" id="certificate_name" name="certificate_name" placeholder="e.g. Laravel Developer"
                           class="form-control @error('certificate_name') is-invalid @enderror"
                           value="{{ old('certificate_name', $certification->certificate_name) }}">
                    @error('certificate_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label for="employee_id" class="form-label">Holder Name (Employee) <span class="text-danger">*</span></label>
                    <select id="employee_id" name="employee_id" class="form-select @error('employee_id') is-invalid @enderror">
                        <option value="">-- Select employee --</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}" @selected(old('employee_id', $certification->employee_id) == $emp->id)>{{ $emp->employee_code }} - {{ $emp->name }}</option>
                        @endforeach
                    </select>
                    @error('employee_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                    <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror">
                        <option value="">-- Select category --</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('category_id', $certification->category_id) == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label for="issuing_organization" class="form-label">Issuing Organization <span class="text-danger">*</span></label>
                    <input type="text" id="issuing_organization" name="issuing_organization" placeholder="e.g. ABC Institute"
                           class="form-control @error('issuing_organization') is-invalid @enderror"
                           value="{{ old('issuing_organization', $certification->issuing_organization) }}">
                    @error('issuing_organization')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label for="status" class="form-label">Status</label>
                    @if ($isAdmin)
                        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                            @foreach (['active' => 'Active', 'pending' => 'Pending', 'expired' => 'Expired', 'rejected' => 'Rejected'] as $val => $label)
                                <option value="{{ $val }}" @selected(old('status', $editing ? $certification->status : 'active') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @else
                        <input type="text" class="form-control bg-light" readonly value="{{ ucfirst($editing ? $certification->display_status : 'pending') }}">
                        <div class="form-text">Only the admin can approve / change the status.</div>
                    @endif
                </div>

                <div class="col-md-6">
                    <label for="issue_date" class="form-label">Issue Date <span class="text-danger">*</span></label>
                    <input type="date" id="issue_date" name="issue_date" max="{{ date('Y-m-d') }}"
                           class="form-control @error('issue_date') is-invalid @enderror"
                           value="{{ old('issue_date', $certification->issue_date?->format('Y-m-d')) }}">
                    @error('issue_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label for="expiry_date" class="form-label">Expiry Date <span class="text-muted small">(leave empty for lifetime)</span></label>
                    <input type="date" id="expiry_date" name="expiry_date"
                           class="form-control @error('expiry_date') is-invalid @enderror"
                           value="{{ old('expiry_date', $certification->expiry_date?->format('Y-m-d')) }}">
                    @error('expiry_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <label for="certificate_file" class="form-label">
                        Certificate File @unless ($editing)<span class="text-danger">*</span>@endunless
                        <span class="text-muted small">(PDF, JPG, PNG - max 4 MB)</span>
                    </label>
                    <input type="file" id="certificate_file" name="certificate_file" accept=".pdf,.jpg,.jpeg,.png"
                           class="form-control @error('certificate_file') is-invalid @enderror">
                    @error('certificate_file')<div class="invalid-feedback">{{ $message }}</div>@enderror

                    @if ($editing && $certification->file_path)
                        <div class="form-text mt-2">
                            Current file: <a href="{{ route('certifications.file', $certification) }}" target="_blank">preview</a>
                            &middot; uploading a new file replaces it.
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" name="remove_file" id="remove_file" value="1">
                                <label class="form-check-label" for="remove_file">Remove current file</label>
                            </div>
                        </div>
                    @endif

                    {{-- live preview of the chosen file --}}
                    <div id="file-preview" class="mt-3 d-none">
                        <div class="small text-muted mb-1">Preview of the selected file:</div>
                        <img id="preview-img" class="img-thumbnail d-none" style="max-height:220px" alt="preview">
                        <div id="preview-pdf" class="d-none text-muted"><i class="bi bi-file-earmark-pdf text-danger fs-3"></i> <span id="pdf-name"></span></div>
                    </div>
                </div>

                <div class="col-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea id="description" name="description" rows="3" placeholder="e.g. Laravel Training Certificate"
                              class="form-control @error('description') is-invalid @enderror">{{ old('description', $certification->description) }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> {{ $editing ? 'Update Certification' : 'Save Certification' }}</button>
                <a href="{{ route('certifications.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('certificate_file').addEventListener('change', function () {
        const file = this.files[0];
        const box = document.getElementById('file-preview');
        const img = document.getElementById('preview-img');
        const pdf = document.getElementById('preview-pdf');
        img.classList.add('d-none'); pdf.classList.add('d-none'); box.classList.add('d-none');
        if (!file) return;

        box.classList.remove('d-none');
        if (file.type.startsWith('image/')) {
            img.src = URL.createObjectURL(file);
            img.classList.remove('d-none');
        } else {
            document.getElementById('pdf-name').textContent = file.name;
            pdf.classList.remove('d-none');
        }
    });
</script>
@endpush
