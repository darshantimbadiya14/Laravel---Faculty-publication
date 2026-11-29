@extends('layouts.app')

@section('title', 'Renewals')

@section('content')
@php $isAdmin = auth()->user()->isAdmin(); @endphp
<div class="card">
    <div class="card-body">
        <form method="GET" class="d-flex flex-wrap gap-2 mb-3">
            <select name="status" class="form-select form-select-sm" style="width:auto">
                <option value="">All requests</option>
                @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $v => $l)
                    <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
                @endforeach
            </select>
            <button class="btn btn-sm btn-primary">Filter</button>
            <a href="{{ route('renewals.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr><th>Date</th><th>Certificate</th><th>Holder</th><th>Old Expiry</th><th>New Expiry</th><th>Requested By</th><th>Status</th>@if ($isAdmin)<th class="text-end">Action</th>@endif</tr>
                </thead>
                <tbody>
                @forelse ($renewals as $r)
                    <tr>
                        <td class="text-nowrap">{{ $r->created_at->format('d-m-Y') }}</td>
                        <td>
                            <a href="{{ route('certifications.show', $r->certification) }}" class="fw-semibold text-decoration-none">{{ $r->certification->certificate_name }}</a>
                            <div class="small text-muted">{{ $r->certification->certificate_number }}</div>
                        </td>
                        <td>{{ $r->certification->employee?->name }}</td>
                        <td class="text-nowrap">{{ $r->old_expiry_date?->format('d-m-Y') ?? '-' }}</td>
                        <td class="text-nowrap">{{ $r->new_expiry_date->format('d-m-Y') }}</td>
                        <td>{{ $r->requester?->name ?? '-' }}@if ($r->remarks)<div class="small text-muted">{{ $r->remarks }}</div>@endif</td>
                        <td>
                            <span class="badge text-bg-{{ $r->status_color }}">{{ ucfirst($r->status) }}</span>
                            @if ($r->processor)<div class="small text-muted">by {{ $r->processor->name }}</div>@endif
                        </td>
                        @if ($isAdmin)
                            <td class="text-end text-nowrap">
                                @if ($r->status === 'pending')
                                    <form action="{{ route('renewals.approve', $r) }}" method="POST" class="d-inline">@csrf
                                        <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Approve</button></form>
                                    <form action="{{ route('renewals.reject', $r) }}" method="POST" class="d-inline">@csrf
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i> Reject</button></form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $isAdmin ? 8 : 7 }}" class="text-center text-muted py-5"><i class="bi bi-arrow-repeat fs-1 d-block"></i> No renewal records found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $renewals->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection
