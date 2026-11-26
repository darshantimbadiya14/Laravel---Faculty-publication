@extends('layouts.guest')

@section('title', 'Login - Certification Portal')

@section('content')
    <div class="card">
        <div class="card-body p-4">
            <h5 class="mb-3"><i class="bi bi-box-arrow-in-right"></i> Login</h5>

            <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autofocus
                           class="form-control @error('email') is-invalid @enderror">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" name="password"
                           class="form-control @error('password') is-invalid @enderror">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label" for="remember">Remember me</label>
                </div>

                <button class="btn btn-primary w-100" type="submit">Login</button>
            </form>

            <hr>
            <div class="small text-muted">
                <strong>Demo logins</strong> (password: <code>password</code>)
                <ul class="mb-2 mt-1 ps-3">
                    <li>Admin: admin@example.com</li>
                    <li>Staff: staff@example.com</li>
                    <li>Employee: rahul@example.com</li>
                </ul>
                <a href="{{ route('verify.index') }}"><i class="bi bi-qr-code-scan"></i> Verify a certificate (no login needed)</a>
            </div>
        </div>
    </div>
@endsection
