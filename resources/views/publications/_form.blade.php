@php
    $field = fn ($name, $default = '') => old($name, $publication->{$name} ?? $default);
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label for="faculty_id" class="form-label">Faculty member *</label>
        <select id="faculty_id" name="faculty_id" class="form-select @error('faculty_id') is-invalid @enderror">
            <option value="">-- Select --</option>
            @foreach ($faculties as $f)
                <option value="{{ $f->id }}" @selected($field('faculty_id') == $f->id)>{{ $f->name }}</option>
            @endforeach
        </select>
        @error('faculty_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="publication_type" class="form-label">Publication type *</label>
        <select id="publication_type" name="publication_type"
                class="form-select @error('publication_type') is-invalid @enderror">
            <option value="">-- Select --</option>
            @foreach (\App\Models\Publication::TYPES as $t)
                <option value="{{ $t }}" @selected($field('publication_type') === $t)>{{ $t }}</option>
            @endforeach
        </select>
        @error('publication_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="title" class="form-label">Title *</label>
        <input type="text" id="title" name="title" value="{{ $field('title') }}"
               class="form-control @error('title') is-invalid @enderror">
        @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="venue" class="form-label">Journal / Conference / Publisher *</label>
        <input type="text" id="venue" name="venue" value="{{ $field('venue') }}"
               class="form-control @error('venue') is-invalid @enderror">
        @error('venue') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="co_authors" class="form-label">Co-authors</label>
        <input type="text" id="co_authors" name="co_authors" value="{{ $field('co_authors') }}"
               class="form-control @error('co_authors') is-invalid @enderror">
        @error('co_authors') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="publication_date" class="form-label">Publication date *</label>
        <input type="date" id="publication_date" name="publication_date"
               value="{{ old('publication_date', $publication->publication_date?->format('Y-m-d')) }}"
               class="form-control @error('publication_date') is-invalid @enderror">
        @error('publication_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="issn_isbn" class="form-label">ISSN / ISBN</label>
        <input type="text" id="issn_isbn" name="issn_isbn" value="{{ $field('issn_isbn') }}"
               class="form-control @error('issn_isbn') is-invalid @enderror">
        @error('issn_isbn') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="doi" class="form-label">DOI</label>
        <input type="text" id="doi" name="doi" value="{{ $field('doi') }}"
               placeholder="10.1000/xyz123" class="form-control @error('doi') is-invalid @enderror">
        @error('doi') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="indexing" class="form-label">Indexing *</label>
        <select id="indexing" name="indexing" class="form-select @error('indexing') is-invalid @enderror">
            @foreach (\App\Models\Publication::INDEXING as $i)
                <option value="{{ $i }}" @selected($field('indexing', 'None') === $i)>{{ $i }}</option>
            @endforeach
        </select>
        @error('indexing') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="status" class="form-label">Status *</label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
            @foreach (\App\Models\Publication::STATUSES as $s)
                <option value="{{ $s }}" @selected($field('status', 'Published') === $s)>{{ $s }}</option>
            @endforeach
        </select>
        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="url" class="form-label">Online link</label>
        <input type="text" id="url" name="url" value="{{ $field('url') }}"
               placeholder="https://" class="form-control @error('url') is-invalid @enderror">
        @error('url') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="abstract" class="form-label">Abstract</label>
        <textarea id="abstract" name="abstract" rows="4"
                  class="form-control @error('abstract') is-invalid @enderror">{{ $field('abstract') }}</textarea>
        @error('abstract') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="mt-4">
    <button type="submit" class="btn btn-primary">Save</button>
    <a href="{{ route('publications.index') }}" class="btn btn-outline-secondary">Cancel</a>
</div>
