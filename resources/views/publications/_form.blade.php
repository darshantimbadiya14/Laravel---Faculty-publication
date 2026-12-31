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
        <div class="input-group has-validation">
            <input type="text" id="doi" name="doi" value="{{ $field('doi') }}"
                   placeholder="10.1000/xyz123" class="form-control @error('doi') is-invalid @enderror">
            <button type="button" id="doi-lookup" class="btn btn-outline-primary"
                    data-url="{{ route('publications.doi-lookup') }}">Fetch details</button>
            @error('doi') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div id="doi-message" class="form-text" aria-live="polite">Fills the form from the DOI.</div>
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

    <div class="col-md-4">
        <label for="volume" class="form-label">Volume</label>
        <input type="text" id="volume" name="volume" value="{{ $field('volume') }}" 
               class="form-control @error('volume') is-invalid @enderror">
        @error('volume') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="issue" class="form-label">Issue</label>
        <input type="text" id="issue" name="issue" value="{{ $field('issue') }}" 
               class="form-control @error('issue') is-invalid @enderror">
        @error('issue') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="pages" class="form-label">Pages</label>
        <input type="text" id="pages" name="pages" value="{{ $field('pages') }}" placeholder="45-52"
               class="form-control @error('pages') is-invalid @enderror">
        @error('pages') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="quartile" class="form-label">Quartile (Scopus / Web of Science)</label>
        <select id="quartile" name="quartile" class="form-select @error('quartile') is-invalid @enderror">
            <option value="">Not applicable</option>
            @foreach (\App\Models\Publication::QUARTILES as $q)
                <option value="{{ $q }}" @selected($field('quartile') === $q)>{{ $q }}</option>
            @endforeach
        </select>
        @error('quartile') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="impact_factor" class="form-label">Impact factor</label>
        <input type="number" id="impact_factor" name="impact_factor" value="{{ $field('impact_factor') }}" min="0" step="0.001"
               class="form-control @error('impact_factor') is-invalid @enderror">
        @error('impact_factor') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="citations" class="form-label">Citations</label>
        <input type="number" id="citations" name="citations" value="{{ $field('citations') }}" placeholder="0" min="0"
               class="form-control @error('citations') is-invalid @enderror">
        @error('citations') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="abstract" class="form-label">Abstract</label>
        <textarea id="abstract" name="abstract" rows="4"
                  class="form-control @error('abstract') is-invalid @enderror">{{ $field('abstract') }}</textarea>
        @error('abstract') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="document" class="form-label">Full text (PDF, up to 10 MB)</label>
        <input type="file" id="document" name="document" accept="application/pdf"
               class="form-control @error('document') is-invalid @enderror">
        @error('document') <div class="invalid-feedback">{{ $message }}</div> @enderror
        @if ($publication->document_path)
            <div class="form-text">Current file: {{ $publication->document_name }}. A new file replaces it.</div>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="remove_document" name="remove_document" value="1">
                <label class="form-check-label" for="remove_document">Remove the current file</label>
            </div>
        @endif
    </div>
</div>

<div class="mt-4">
    <button type="submit" class="btn btn-primary">Save</button>
    <a href="{{ route('publications.index') }}" class="btn btn-outline-secondary">Cancel</a>
</div>

@push('scripts')
<script>
    document.getElementById('doi-lookup').addEventListener('click', async (event) => {
        const button = event.currentTarget;
        const message = document.getElementById('doi-message');
        const doi = document.getElementById('doi').value.trim();

        if (!doi) {
            message.textContent = 'Enter a DOI first.';
            return;
        }

        button.disabled = true;
        message.textContent = 'Looking up the DOI...';

        try {
            const response = await fetch(button.dataset.url + '?doi=' + encodeURIComponent(doi), {
                headers: { Accept: 'application/json' },
            });
            const details = await response.json();

            if (!response.ok) {
                message.textContent = response.status === 429 ? 'Too many lookups. Try again in a minute.' : details.message;
                return;
            }

            Object.entries(details).forEach(([name, value]) => {
                const field = document.getElementById(name);
                if (field) field.value = value;
            });
            message.textContent = 'Details filled in. Please check them before saving, and remove your own name from the co-authors.';
        } catch (error) {
            message.textContent = 'The lookup failed. Check your connection or fill in the details yourself.';
        } finally {
            button.disabled = false;
        }
    });
</script>
@endpush
