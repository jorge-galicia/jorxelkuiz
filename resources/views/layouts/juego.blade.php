<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#7f1d1d">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($titulo) ? $titulo.' · ' : '' }}JorxelKuiz</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh select-none antialiased text-white {{ ($tema ?? 'normal') === 'navidad'
    ? 'bg-linear-to-br from-red-800 via-red-900 to-emerald-900'
    : 'bg-linear-to-br from-indigo-700 to-purple-900' }}">
    @yield('contenido')
</body>
</html>
