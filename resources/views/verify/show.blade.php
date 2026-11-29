@extends('layouts.guest')

@section('title', 'Certificate Verification')

@section('content')
@if (! $certification)
    <div class="card">
        <div class="card-body p-4 text-center">
            <i class="bi bi-x-octagon-fill text-danger" style="font-size:3.5rem"></i>
            <h4 class="mt-2 text-danger">NOT FOUND</h4>
            <p class="text-muted mb-3">This certificate is not registered in our system, or the link is invalid.</p>
            <a href="{{ route('verify.index') }}" class="btn btn-outline-primary">Verify another certificate</a>
        </div>
    </div>
@else
    @php
        $s = $certification->display_status;
        $map = [
            'active'   => ['success', 'bi-patch-check-fill',        'VALID',            'This certificate is registered and currently valid.'],
            'expired'  => ['danger',  'bi-clock-history',           'EXPIRED',          'This certificate is registered but its validity has ended.'],
            'pending'  => ['warning', 'bi-hourglass-split',         'PENDING APPROVAL', 'This certificate is registered but has not been approved yet.'],
            'rejected' => ['secondary', 'bi-slash-circle-fill',     'REJECTED',         'This certificate was rejected and is not valid.'],
        ];
        [$color, $icon, $label, $text] = $map[$s];
    @endphp

    <div class="card">
        <div class="card-body p-4">
            <div class="text-center mb-3">
                <i class="bi {{ $icon }} text-{{ $color }}" style="font-size:3.5rem"></i>
                <h3 class="mt-1 text-{{ $color }}">{{ $label }}</h3>
                <div class="text-muted">{{ $text }}</div>
            </div>

            <table class="table table-bordered mb-3">
                <tbody>
                <tr><th class="bg-light" style="width:40%">Certificate Number</th><td>{{ $certification->certificate_number }}</td></tr>
                <tr><th class="bg-light">Certificate Holder</th><td>{{ $certification->employee->name }}</td></tr>
                <tr><th class="bg-light">Certificate Name</th><td>{{ $certification->certificate_name }}</td></tr>
                <tr><th class="bg-light">Issuing Organization</th><td>{{ $certification->issuing_organization }}</td></tr>
                <tr><th class="bg-light">Issue Date</th><td>{{ $certification->issue_date->format('d-m-Y') }}</td></tr>
                <tr><th class="bg-light">Expiry Date</th><td>{{ $certification->expiry_date?->format('d-m-Y') ?? 'No expiry (lifetime)' }}</td></tr>
                <tr><th class="bg-light">Verification Status</th><td><span class="badge text-bg-{{ $color }}">{{ $label }}</span></td></tr>
                </tbody>
            </table>

            <div class="alert alert-light border small mb-3">
                <i class="bi bi-info-circle"></i> This page confirms only that the certificate is registered in this system.
                For full authenticity, please also confirm with the issuing organization.
            </div>

            <div class="text-center"><a href="{{ route('verify.index') }}" class="btn btn-outline-primary btn-sm">Verify another certificate</a></div>
        </div>
    </div>
@endif
@endsection
