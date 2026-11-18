<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Sistem Evaluasi OBE' }}</title>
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
