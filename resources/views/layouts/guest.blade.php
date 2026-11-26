<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Certification Portal')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #1e293b 0%, #334155 100%); min-height: 100vh; }
        .card { border: 0; box-shadow: 0 10px 30px rgba(0,0,0,.25); }
    </style>
</head>
<body class="d-flex align-items-center">
    <div class="container py-4">
        <div class="text-center text-white mb-4">
            <i class="bi bi-patch-check-fill text-warning fs-1"></i>
            <h3 class="mt-2 mb-0">Certification Management Portal</h3>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                @yield('content')
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
