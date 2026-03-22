<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>403 – Access Denied</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/favicon.ico') }}"/>
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/iconify-icons.css') }}"/>
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}"/>
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}"/>
    <style>
        body { display: flex; align-items: center; justify-content: center; min-height: 100vh; background: #f5f5f9; }
        .error-wrapper { text-align: center; max-width: 480px; padding: 2rem; }
        .error-code { font-size: 6rem; font-weight: 800; color: #696cff; line-height: 1; }
        .error-icon { font-size: 4rem; color: #ff3e1d; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <div class="error-wrapper">
        <div class="error-icon">
            <span class="iconify" data-icon="tabler:lock"></span>
        </div>
        <div class="error-code">403</div>
        <h2 class="mt-3 mb-2">Access Denied</h2>
        <p class="text-muted mb-4">{{ $exception->getMessage() ?: "You don't have permission to access this page." }}</p>
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : '/' }}" class="btn btn-primary me-2 waves-effect waves-light">
            <span class="iconify me-1" data-icon="tabler:arrow-left"></span> Go Back
        </a>
        <a href="{{ route('app.dashboard') }}" class="btn btn-outline-secondary waves-effect">
            <span class="iconify me-1" data-icon="tabler:home"></span> Dashboard
        </a>
    </div>
    <script src="{{ asset('assets/vendor/libs/iconify/iconify.min.js') }}"></script>
</body>
</html>
