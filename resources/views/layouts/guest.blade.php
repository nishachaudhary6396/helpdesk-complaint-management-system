<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') &middot; {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #1f2a44 0%, #3b4a7a 100%); min-height: 100vh; }
        .auth-card { max-width: 440px; width: 100%; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center py-4">
    <div class="auth-card px-3">
        <div class="text-center text-white mb-4">
            <i class="bi bi-headset display-4"></i>
            <h1 class="h4 mt-2 mb-0">{{ config('app.name') }}</h1>
            <small class="opacity-75">Employee complaints &amp; support requests</small>
        </div>

        <div class="card shadow border-0">
            <div class="card-body p-4">
                @yield('content')
            </div>
        </div>
    </div>
</body>
</html>
