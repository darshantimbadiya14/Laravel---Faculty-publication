@extends('layouts.guest')

@section('title', 'Verify Certificate')

@section('content')
    <div class="card">
        <div class="card-body p-4">
            <h5 class="mb-1"><i class="bi bi-qr-code-scan"></i> Verify a Certificate</h5>
            <p class="text-muted">Scan the QR code printed on the certificate, or type the certificate number below.</p>

            <form method="POST" action="{{ route('verify.search') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="certificate_number" class="form-label">Certificate Number</label>
                    <input type="text" id="certificate_number" name="certificate_number" placeholder="e.g. CERT-1001"
                           value="{{ old('certificate_number') }}" autofocus
                           class="form-control @error('certificate_number') is-invalid @enderror">
                    @error('certificate_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-primary w-100" type="submit">Verify</button>
            </form>

            @guest
                <div class="text-center mt-3"><a href="{{ route('login') }}">Back to login</a></div>
            @else
                <div class="text-center mt-3"><a href="{{ route('dashboard') }}">Back to dashboard</a></div>
            @endguest
        </div>
    </div>
@endsection
