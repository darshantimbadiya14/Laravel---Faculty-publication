<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Faculty Publications')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @include('partials.theme')
</head>
<body class="d-flex align-items-center">
    <div class="container py-4">
        <div class="position-absolute top-0 end-0 p-3">@include('partials.theme-toggle')</div>
        <div class="text-center mb-4">
            <span class="stat-icon"><i class="bi bi-journal-bookmark-fill"></i></span>
            <h3 class="fw-bold mb-0">Faculty Publication Management</h3>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-5 col-md-8">
                @yield('content')
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
