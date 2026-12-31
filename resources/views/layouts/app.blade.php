<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Faculty Publication Management')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @include('partials.theme')
    @stack('styles')
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-glass container d-print-none">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ route('dashboard') }}"><span class="brand-icon"><i class="bi bi-journal-bookmark-fill"></i></span> Faculty Publications</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#main-nav"
                aria-controls="main-nav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="main-nav">
            <ul class="navbar-nav me-auto gap-1">
                @php
                    $links = ['dashboard' => 'Dashboard', 'publications.index' => 'Publications', 'faculties.index' => 'Faculty'];
                    if (auth()->user()?->canManagePublications()) {
                        $links += ['publications.import' => 'Import', 'publications.trash' => 'Recycle bin'];
                    }
                    if (auth()->user()?->isAdmin()) {
                        $links += ['logs.index' => 'Activity log'];
                    }
                @endphp
                @foreach ($links as $name => $label)
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs($name) ? 'active' : '' }}" href="{{ route($name) }}">{{ $label }}</a>
                    </li>
                @endforeach
            </ul>
            <div class="d-flex flex-wrap align-items-center gap-2">
            @auth
                <span class="navbar-text">
                    {{ auth()->user()->name }} <span class="badge text-bg-primary">{{ ucfirst(auth()->user()->role) }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-sm btn-outline-danger">Logout</button>
                </form>
            @endauth
            @include('partials.theme-toggle')
            </div>
        </div>
    </div>
</nav>

<main class="container pb-5">
    @foreach (['success' => 'success', 'error' => 'danger'] as $key => $colour)
        @if (session($key))
            <div class="alert alert-{{ $colour }} alert-dismissible fade show d-print-none" role="alert">
                {{ session($key) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
    @endforeach

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            Please correct the following and try again:
            <ul class="mb-0">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
