<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#b91c1c">
    <title>{{ isset($titulo) ? $titulo.' · ' : '' }}JorxelKuiz</title>
    <link rel="manifest" href="{{ route('manifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('marca/kuiz-icono.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('marca/apple-touch-icon.png') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Kuiz">
    <meta name="sw-url" content="{{ asset('sw.js') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    @auth
        <header class="bg-red-700 text-white">
            <div class="mx-auto flex max-w-3xl items-center justify-between px-4 py-3">
                <a href="{{ route('quizzes.index') }}" class="text-lg font-bold">JorxelKuiz</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded px-3 py-1 text-sm hover:bg-red-800">Salir</button>
                </form>
            </div>
        </header>
    @endauth

    <main class="mx-auto max-w-3xl px-4 py-6">
        @if (session('ok'))
            <div class="mb-4 rounded-lg bg-green-100 px-4 py-3 text-green-800" role="status">{{ session('ok') }}</div>
        @endif

        @yield('contenido')
    </main>
</body>
</html>
