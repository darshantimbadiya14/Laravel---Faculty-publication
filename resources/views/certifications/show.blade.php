@extends('layouts.app')

@section('title', 'Certification Details')

@section('content')
@php
    $u = auth()->user();
    $c = $certification;
    $status = $c->display_status;
    $canRenew = in_array($status, ['active', 'expired'], true) && ! $hasPendingRenewal;
@endphp

{{-- ============ Header / actions ============ --}}
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h4 class="mb-1">{{ $c->certificate_name }} @include('partials.status-badge', ['c' => $c])</h4>
        <div class="text-muted">{{ $c->certificate_number }} &middot; {{ $c->employee->name }}</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('certifications.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>

        @if (! in_array($status, ['pending', 'rejected']))
            <a href="{{ route('certifications.pdf', $c) }}" class="btn btn-sm btn-success"><i class="bi bi-file-earmark-pdf"></i> Download Certificate PDF</a>
        @endif
        @if ($c->file_path)
            <a href="{{ route('certifications.file.download', $c) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-download"></i> Original File</a>
        @endif

        @unless ($u->isEmployee())
            <a href="{{ route('certifications.edit', $c) }}" class="btn btn-sm btn-primary"><i class="bi bi-pencil"></i> Edit</a>
        @endunless

        @if ($u->isAdmin())
            @if ($status === 'pending' || $status === 'rejected')
                <form action="{{ route('certifications.approve', $c) }}" method="POST">@csrf
                    <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Approve</button></form>
            @endif
            @if ($status === 'pending')
                <form action="{{ route('certifications.reject', $c) }}" method="POST">@csrf
                    <button class="btn btn-sm btn-warning"><i class="bi bi-x-lg"></i> Reject</button></form>
            @endif
            <form action="{{ route('certifications.destroy', $c) }}" method="POST" onsubmit="return confirm('Move this certification to Trash?');">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Delete</button>
            </form>
        @endif
    </div>
</div>

<div class="row g-4">
    {{-- ============ Left: details + QR ============ --}}
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header bg-white"><strong><i class="bi bi-info-circle"></i> Details</strong></div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-5">Certificate No.</dt><dd class="col-7">{{ $c->certificate_number }}</dd>
                    <dt class="col-5">Certificate Name</dt><dd class="col-7">{{ $c->certificate_name }}</dd>
                    <dt class="col-5">Holder</dt>
                    <dd class="col-7">
                        @if ($u->isAdmin())
                            <a href="{{ route('employees.show', $c->employee) }}">{{ $c->employee->name }}</a>
                        @else
                            {{ $c->employee->name }}
                        @endif
                        <div class="small text-muted">{{ $c->employee->employee_code }}</div>
                    </dd>
                    <dt class="col-5">Category</dt><dd class="col-7">{{ $c->category->name }}</dd>
                    <dt class="col-5">Organization</dt><dd class="col-7">{{ $c->issuing_organization }}</dd>
                    <dt class="col-5">Issue Date</dt><dd class="col-7">{{ $c->issue_date->format('d-m-Y') }}</dd>
                    <dt class="col-5">Expiry Date</dt>
                    <dd class="col-7">
                        {{ $c->expiry_date?->format('d-m-Y') ?? 'No expiry (lifetime)' }}
                        @if ($c->days_left !== null)
                            @if ($c->days_left < 0)
                                <div class="small text-danger">Expired {{ abs($c->days_left) }} day(s) ago</div>
                            @elseif ($c->days_left <= 30)
                                <div class="small text-warning">{{ $c->days_left }} day(s) left</div>
                            @else
                                <div class="small text-muted">{{ $c->days_left }} day(s) left</div>
                            @endif
                        @endif
                    </dd>
                    <dt class="col-5">Status</dt><dd class="col-7">@include('partials.status-badge', ['c' => $c])</dd>
                    <dt class="col-5">Description</dt><dd class="col-7">{{ $c->description ?: '-' }}</dd>
                    <dt class="col-5">Added on</dt><dd class="col-7">{{ $c->created_at->format('d-m-Y h:i A') }}</dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white"><strong><i class="bi bi-qr-code"></i> Verification QR Code</strong></div>
            <div class="card-body text-center">
                <div class="d-inline-block p-2 border rounded bg-white">{!! $qrSvg !!}</div>
                <div class="small text-muted mt-2">Scan to verify this certificate</div>
                <a href="{{ $c->verify_url }}" target="_blank" class="small text-break">{{ $c->verify_url }}</a>
            </div>
        </div>
    </div>

    {{-- ============ Right: preview + renewal ============ --}}
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header bg-white"><strong><i class="bi bi-file-earmark-image"></i> Certificate Preview</strong></div>
            <div class="card-body text-center">
                @if ($c->file_path && $c->file_is_image)
                    <img src="{{ route('certifications.file', $c) }}" class="img-fluid border rounded" alt="Certificate">
                @elseif ($c->file_path)
                    <iframe src="{{ route('certifications.file', $c) }}" style="width:100%;height:520px;border:1px solid #dee2e6;border-radius:.4rem"></iframe>
                @else
                    <div class="text-muted py-5"><i class="bi bi-file-earmark-x fs-1 d-block"></i> No file uploaded.</div>
                @endif
            </div>
        </div>

        {{-- ============ Renewal ============ --}}
        <div class="card mb-4">
            <div class="card-header bg-white"><strong><i class="bi bi-arrow-repeat"></i> Renewal</strong></div>
            <div class="card-body">
                @if ($canRenew)
                    <form action="{{ route('renewals.store', $c) }}" method="POST" novalidate>
                        @csrf
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label for="new_expiry_date" class="form-label">New Expiry Date <span class="text-danger">*</span></label>
                                <input type="date" id="new_expiry_date" name="new_expiry_date" value="{{ old('new_expiry_date') }}"
                                       class="form-control @error('new_expiry_date') is-invalid @enderror">
                                @error('new_expiry_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-5">
                                <label for="remarks" class="form-label">Remarks</label>
                                <input type="text" id="remarks" name="remarks" value="{{ old('remarks') }}" placeholder="Optional"
                                       class="form-control @error('remarks') is-invalid @enderror">
                                @error('remarks')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button class="btn btn-primary w-100" type="submit">
                                    {{ $u->isAdmin() ? 'Renew Now' : 'Request Renewal' }}
                                </button>
                            </div>
                        </div>
                        @unless ($u->isAdmin())
                            <div class="form-text">Your request will be reviewed by the admin.</div>
                        @endunless
                    </form>
                @elseif ($hasPendingRenewal)
                    <div class="alert alert-warning mb-0"><i class="bi bi-hourglass-split"></i> A renewal request is pending approval.</div>
                @else
                    <div class="text-muted">Renewal is available only for approved certifications.</div>
                @endif
            </div>
        </div>

        {{-- ============ Renewal history ============ --}}
        <div class="card">
            <div class="card-header bg-white"><strong><i class="bi bi-clock-history"></i> Renewal History</strong></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Date</th><th>Old Expiry</th><th>New Expiry</th><th>By</th><th>Status</th>@if ($u->isAdmin())<th></th>@endif</tr></thead>
                    <tbody>
                    @forelse ($c->renewals as $r)
                        <tr>
                            <td class="text-nowrap">{{ $r->created_at->format('d-m-Y') }}</td>
                            <td class="text-nowrap">{{ $r->old_expiry_date?->format('d-m-Y') ?? '-' }}</td>
                            <td class="text-nowrap">{{ $r->new_expiry_date->format('d-m-Y') }}</td>
                            <td>{{ $r->requester?->name ?? '-' }}@if ($r->remarks)<div class="small text-muted">{{ $r->remarks }}</div>@endif</td>
                            <td><span class="badge text-bg-{{ $r->status_color }}">{{ ucfirst($r->status) }}</span></td>
                            @if ($u->isAdmin())
                                <td class="text-end text-nowrap">
                                    @if ($r->status === 'pending')
                                        <form action="{{ route('renewals.approve', $r) }}" method="POST" class="d-inline">@csrf
                                            <button class="btn btn-sm btn-success" title="Approve"><i class="bi bi-check-lg"></i></button></form>
                                        <form action="{{ route('renewals.reject', $r) }}" method="POST" class="d-inline">@csrf
                                            <button class="btn btn-sm btn-outline-danger" title="Reject"><i class="bi bi-x-lg"></i></button></form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $u->isAdmin() ? 6 : 5 }}" class="text-center text-muted py-4">No renewals yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
