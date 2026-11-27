<div class="row g-3">
    <div class="col-md-4">
        <label for="employee_code" class="form-label">Employee code *</label>
        <input type="text" id="employee_code" name="employee_code"
               value="{{ old('employee_code', $faculty->employee_code) }}"
               class="form-control @error('employee_code') is-invalid @enderror">
        @error('employee_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-8">
        <label for="name" class="form-label">Full name *</label>
        <input type="text" id="name" name="name" value="{{ old('name', $faculty->name) }}"
               class="form-control @error('name') is-invalid @enderror">
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="email" class="form-label">E-mail *</label>
        <input type="email" id="email" name="email" value="{{ old('email', $faculty->email) }}"
               class="form-control @error('email') is-invalid @enderror">
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="phone" class="form-label">Phone</label>
        <input type="text" id="phone" name="phone" value="{{ old('phone', $faculty->phone) }}"
               class="form-control @error('phone') is-invalid @enderror">
        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="department" class="form-label">Department *</label>
        <select id="department" name="department" class="form-select @error('department') is-invalid @enderror">
            <option value="">-- Select --</option>
            @foreach (\App\Models\Faculty::DEPARTMENTS as $d)
                <option value="{{ $d }}" @selected(old('department', $faculty->department) === $d)>{{ $d }}</option>
            @endforeach
        </select>
        @error('department') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="designation" class="form-label">Designation *</label>
        <select id="designation" name="designation" class="form-select @error('designation') is-invalid @enderror">
            <option value="">-- Select --</option>
            @foreach (\App\Models\Faculty::DESIGNATIONS as $d)
                <option value="{{ $d }}" @selected(old('designation', $faculty->designation) === $d)>{{ $d }}</option>
            @endforeach
        </select>
        @error('designation') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="mt-4">
    <button type="submit" class="btn btn-primary">Save</button>
    <a href="{{ route('faculties.index') }}" class="btn btn-outline-secondary">Cancel</a>
</div>
