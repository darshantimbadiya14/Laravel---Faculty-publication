@extends('layouts.app')

@php $editing = $employee->exists; @endphp

@section('title', $editing ? 'Edit Employee' : 'Add Employee')

@section('content')
<div class="card">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi {{ $editing ? 'bi-pencil-square' : 'bi-person-plus' }}"></i> {{ $editing ? 'Edit Employee' : 'Add New Employee' }}</h5>
        <a href="{{ route('employees.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data" novalidate
              action="{{ $editing ? route('employees.update', $employee) : route('employees.store') }}">
            @csrf
            @if ($editing) @method('PUT') @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong><i class="bi bi-exclamation-triangle-fill"></i> Please fix the following errors:</strong>
                    <ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <div class="row g-3">
                <div class="col-md-4">
                    <label for="employee_code" class="form-label">Employee ID <span class="text-danger">*</span></label>
                    <input type="text" id="employee_code" name="employee_code" class="form-control @error('employee_code') is-invalid @enderror"
                           value="{{ old('employee_code', $employee->employee_code) }}">
                    @error('employee_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-8">
                    <label for="name" class="form-label">Employee Name <span class="text-danger">*</span></label>
                    <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $employee->name) }}">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $employee->email) }}">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="phone" class="form-label">Phone</label>
                    <input type="text" id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $employee->phone) }}">
                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label for="department" class="form-label">Department <span class="text-danger">*</span></label>
                    <input type="text" id="department" name="department" class="form-control @error('department') is-invalid @enderror" value="{{ old('department', $employee->department) }}">
                    @error('department')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="designation" class="form-label">Designation <span class="text-danger">*</span></label>
                    <input type="text" id="designation" name="designation" class="form-control @error('designation') is-invalid @enderror" value="{{ old('designation', $employee->designation) }}">
                    @error('designation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="joining_date" class="form-label">Joining Date <span class="text-danger">*</span></label>
                    <input type="date" id="joining_date" name="joining_date" max="{{ date('Y-m-d') }}" class="form-control @error('joining_date') is-invalid @enderror"
                           value="{{ old('joining_date', $employee->joining_date?->format('Y-m-d')) }}">
                    @error('joining_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label for="profile_image" class="form-label">Profile Image <span class="text-muted small">(JPG / PNG, max 2 MB)</span></label>
                    <input type="file" id="profile_image" name="profile_image" accept=".jpg,.jpeg,.png" class="form-control @error('profile_image') is-invalid @enderror">
                    @error('profile_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if ($employee->profile_image_url)
                        <img src="{{ $employee->profile_image_url }}" class="avatar mt-2" alt="">
                    @endif
                </div>

                <div class="col-md-6">
                    <label for="password" class="form-label">Login Password <span class="text-muted small">(optional)</span></label>
                    <input type="password" id="password" name="password" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">
                        @if ($editing && $employee->user)
                            This employee already has a login. Type a password only to change it.
                        @else
                            Fill this to create a login so the employee can see their own certificates (login = employee email).
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> {{ $editing ? 'Update Employee' : 'Save Employee' }}</button>
                <a href="{{ route('employees.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
