@extends('layouts.app')

@section('title', auth()->user()->isEmployee() ? 'My Certifications' : 'All Certifications')

@section('content')
@php
    $u = auth()->user();
    $canManage = ! $u->isEmployee();   // admin or staff
    $isAdmin = $u->isAdmin();
@endphp

<div class="card">
    <div class="card-body">

        {{-- ============ Search & filters ============ --}}
        <form method="GET" action="{{ route('certifications.index') }}" class="row g-2 mb-3">
            <div class="col-lg-3 col-md-6">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, number, holder, organization...">
            </div>
            <div class="col-lg-2 col-md-6">
                <select name="category_id" class="form-select">
                    <option value="">All categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            @if ($canManage)
                <div class="col-lg-2 col-md-6">
                    <select name="employee_id" class="form-select">
                        <option value="">All holders</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}" @selected(request('employee_id') == $emp->id)>{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-lg-2 col-md-6">
                <select name="status" class="form-select">
                    <option value="">All status</option>
                    @foreach (['active' => 'Active', 'pending' => 'Pending', 'expired' => 'Expired', 'rejected' => 'Rejected', 'expiring' => 'Expiring soon'] as $val => $label)
                        <option value="{{ $val }}" @selected(request('status') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-3 col-md-12 d-flex gap-2">
                <button class="btn btn-primary flex-fill" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <a href="{{ route('certifications.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
            </div>
            @if ($canManage)
                <div class="col-lg-2 col-md-6">
                    <label class="form-label small text-muted mb-0">Expiry from</label>
                    <input type="date" name="expiry_from" value="{{ request('expiry_from') }}" class="form-control">
                </div>
                <div class="col-lg-2 col-md-6">
                    <label class="form-label small text-muted mb-0">Expiry to</label>
                    <input type="date" name="expiry_to" value="{{ request('expiry_to') }}" class="form-control">
                </div>
            @endif
        </form>

        {{-- ============ Export buttons ============ --}}
        @if ($canManage)
            <div class="d-flex justify-content-end gap-2 mb-2">
                <a href="{{ route('certifications.export.excel', request()->query()) }}" class="btn btn-sm btn-success"><i class="bi bi-file-earmark-excel"></i> Export Excel</a>
                <a href="{{ route('certifications.export.pdf', request()->query()) }}" class="btn btn-sm btn-danger"><i class="bi bi-file-earmark-pdf"></i> Export PDF</a>
                <a href="{{ route('certifications.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Add Certification</a>
            </div>
        @endif

        {{-- ============ Bulk actions (admin) + table ============ --}}
        <form method="POST" id="bulk-form">
            @csrf

            @if ($isAdmin)
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2 p-2 bg-light rounded">
                    <span class="small text-muted me-1"><i class="bi bi-check2-square"></i> Selected: <strong id="selected-count">0</strong></span>
                    <select name="status" class="form-select form-select-sm" style="width:auto">
                        <option value="">Change status to...</option>
                        @foreach (['active' => 'Active', 'pending' => 'Pending', 'expired' => 'Expired', 'rejected' => 'Rejected'] as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" formaction="{{ route('certifications.bulk-status') }}" class="btn btn-sm btn-outline-primary"
                            onclick="return bulkCheck('Change the status of the selected certifications?');">
                        <i class="bi bi-arrow-repeat"></i> Update Status
                    </button>
                    <button type="submit" formaction="{{ route('certifications.bulk-delete') }}" class="btn btn-sm btn-outline-danger"
                            onclick="return bulkCheck('Move the selected certifications to Trash?');">
                        <i class="bi bi-trash"></i> Delete Selected
                    </button>
                </div>
                @error('ids')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                @error('status')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
            @endif

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr>
                        @if ($isAdmin)<th style="width:30px"><input type="checkbox" class="form-check-input" id="select-all"></th>@endif
                        <th>#</th>
                        <th>Certificate</th>
                        <th>Holder</th>
                        <th>Organization</th>
                        <th>Issue</th>
                        <th>Expiry</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($certifications as $c)
                        <tr>
                            @if ($isAdmin)<td><input type="checkbox" class="form-check-input row-check" name="ids[]" value="{{ $c->id }}"></td>@endif
                            <td>{{ $certifications->firstItem() + $loop->index }}</td>
                            <td>
                                <a href="{{ route('certifications.show', $c) }}" class="fw-semibold text-decoration-none">{{ $c->certificate_name }}</a>
                                <div class="small text-muted">{{ $c->certificate_number }} &middot; {{ $c->category->name }}</div>
                            </td>
                            <td>{{ $c->employee->name }}<div class="small text-muted">{{ $c->employee->employee_code }}</div></td>
                            <td>{{ $c->issuing_organization }}</td>
                            <td class="text-nowrap">{{ $c->issue_date->format('d-m-Y') }}</td>
                            <td class="text-nowrap">
                                {{ $c->expiry_date?->format('d-m-Y') ?? 'No expiry' }}
                                @if ($c->display_status === 'active' && $c->days_left !== null && $c->days_left <= 30)
                                    <div class="small text-danger">{{ $c->days_left }} day(s) left</div>
                                @endif
                            </td>
                            <td>@include('partials.status-badge', ['c' => $c])</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('certifications.show', $c) }}" class="btn btn-sm btn-outline-info" title="View"><i class="bi bi-eye"></i></a>
                                @if (! in_array($c->display_status, ['pending', 'rejected']))
                                    <a href="{{ route('certifications.pdf', $c) }}" class="btn btn-sm btn-outline-success" title="Download certificate PDF"><i class="bi bi-download"></i></a>
                                @endif
                                @if ($canManage)
                                    <a href="{{ route('certifications.edit', $c) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                @endif
                                @if ($isAdmin)
                                    <button type="submit" form="delete-{{ $c->id }}" class="btn btn-sm btn-outline-danger" title="Delete"
                                            onclick="return confirm('Move this certification to Trash?');"><i class="bi bi-trash"></i></button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isAdmin ? 9 : 8 }}" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-1 d-block"></i> No certifications found.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </form>

        {{-- single-row delete forms live outside the bulk form (HTML does not allow nested forms) --}}
        @if ($isAdmin)
            @foreach ($certifications as $c)
                <form id="delete-{{ $c->id }}" method="POST" action="{{ route('certifications.destroy', $c) }}" class="d-none">
                    @csrf @method('DELETE')
                </form>
            @endforeach
        @endif

        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
            <div class="small text-muted">
                @if ($certifications->total() > 0)
                    Showing {{ $certifications->firstItem() }} to {{ $certifications->lastItem() }} of {{ $certifications->total() }} records
                @endif
            </div>
            {{ $certifications->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection

@if (auth()->user()->isAdmin())
@push('scripts')
<script>
    const selectAll = document.getElementById('select-all');
    const checks = () => Array.from(document.querySelectorAll('.row-check'));
    const counter = document.getElementById('selected-count');

    function refreshCount() {
        if (counter) counter.textContent = checks().filter(c => c.checked).length;
    }
    if (selectAll) {
        selectAll.addEventListener('change', () => { checks().forEach(c => c.checked = selectAll.checked); refreshCount(); });
    }
    document.addEventListener('change', e => { if (e.target.classList.contains('row-check')) refreshCount(); });

    function bulkCheck(message) {
        if (checks().filter(c => c.checked).length === 0) {
            alert('Please select at least one certification.');
            return false;
        }
        return confirm(message);
    }
</script>
@endpush
@endif
