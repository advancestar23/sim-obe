<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Sistem Informasi Manajemen OBE' }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="login-page bg-body-secondary d-flex align-items-center justify-content-center min-vh-100">
    <div class="login-box" style="width: 420px; max-width: 95%;">
        {{ $slot }}
    </div>
    @livewireScripts
</body>
</html>
